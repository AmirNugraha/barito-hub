<?php

use App\Modules\Persuratan\Actions\ExportLetterRegister;
use App\Modules\Persuratan\Data\RegisterFilter;
use App\Modules\Persuratan\Enums\LetterChannel;
use App\Modules\Persuratan\Enums\LetterStatus;
use App\Modules\Persuratan\Filament\Resources\OutgoingLetters\Pages\ListOutgoingLetters;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

/*
| Register nomor surat di panel /persuratan (AC09): terbitkan, batalkan
| dengan alasan, saring per jenis naskah, jalur, seksi, tahun, dan ekspor XLSX.
*/

beforeEach(function () {
    seedPersuratan();
    Filament::setCurrentPanel('persuratan');
});

/**
 * @return list<list<string>> baris lembar pertama, termasuk judul kolom
 */
function readRegisterXlsx(string $contents): array
{
    $path = sys_get_temp_dir().'/hub-test-'.Str::uuid7().'.xlsx';
    file_put_contents($path, $contents);

    $reader = new Reader;
    $reader->open($path);
    $rows = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = array_map(fn (mixed $value): string => (string) $value, $row->toArray());
        }

        break;
    }

    $reader->close();
    unlink($path);

    return $rows;
}

it('menerbitkan nomor lewat panel dan mencatat kejadian', function () {
    $operator = createLetterOperator();
    $this->actingAs($operator);

    Livewire::test(ListOutgoingLetters::class)
        ->callAction('issue', letterInput(['subject' => 'Permohonan data DAS']))
        ->assertHasNoActionErrors()
        ->assertNotified();

    $letter = OutgoingLetter::query()->sole();

    expect($letter->subject)->toBe('Permohonan data DAS')
        ->and($letter->operator_id)->toBe($operator->id)
        ->and($letter->sequence)->toBe(1)
        ->and(AppEvent::query()->where('event_type', 'surat.number.issued')->count())->toBe(1);
});

it('menampilkan galat isian saat menerbitkan nomor', function () {
    $this->actingAs(createLetterOperator());

    Livewire::test(ListOutgoingLetters::class)
        ->callAction('issue', letterInput(['subject' => '']))
        ->assertHasActionErrors(['subject']);

    // Aturan tahun surat diperiksa DTO, lalu galatnya dipetakan ke isian formulir.
    Livewire::test(ListOutgoingLetters::class)
        ->callAction('issue', letterInput(['letter_date' => now()->addYears(2)->toDateString()]))
        ->assertHasActionErrors(['letter_date']);

    expect(OutgoingLetter::query()->count())->toBe(0);
});

it('membatalkan nomor dengan alasan dan menolak alasan yang terlalu pendek', function () {
    $operator = createLetterOperator();
    $this->actingAs($operator);
    $letter = issueLetter($operator);

    Livewire::test(ListOutgoingLetters::class)
        ->callAction(TestAction::make('cancel')->table($letter), ['cancel_reason' => 'salah'])
        ->assertHasActionErrors(['cancel_reason']);

    expect($letter->refresh()->status)->toBe(LetterStatus::Used);

    Livewire::test(ListOutgoingLetters::class)
        ->callAction(TestAction::make('cancel')->table($letter), ['cancel_reason' => 'Perihal surat berubah sebelum dikirim'])
        ->assertHasNoActionErrors();

    expect($letter->refresh()->status)->toBe(LetterStatus::Cancelled)
        ->and($letter->cancel_reason)->toBe('Perihal surat berubah sebelum dikirim');

    Livewire::test(ListOutgoingLetters::class)
        ->assertActionHidden(TestAction::make('cancel')->table($letter));
});

it('menyaring register per jenis naskah, jalur, seksi, dan status', function () {
    $operator = createLetterOperator();
    $this->actingAs($operator);
    $rhl = Unit::query()->where('code', 'RHL')->value('id');

    $surat = issueLetter($operator);
    $nota = issueLetter($operator, ['document_type_id' => typeId('ND'), 'channel' => 'non_srikandi', 'unit_id' => $rhl]);
    $batal = issueLetter($operator);
    $batal->update(['status' => LetterStatus::Cancelled, 'cancel_reason' => 'Dibatalkan untuk tes', 'cancelled_at' => now()]);

    Livewire::test(ListOutgoingLetters::class)
        ->assertCanSeeTableRecords([$surat, $nota, $batal])
        ->filterTable('document_type_id', typeId('ND'))
        ->assertCanSeeTableRecords([$nota])
        ->assertCanNotSeeTableRecords([$surat, $batal]);

    Livewire::test(ListOutgoingLetters::class)
        ->filterTable('channel', LetterChannel::NonSrikandi->value)
        ->assertCanSeeTableRecords([$nota])
        ->assertCanNotSeeTableRecords([$surat]);

    Livewire::test(ListOutgoingLetters::class)
        ->filterTable('unit_id', $rhl)
        ->assertCanSeeTableRecords([$nota])
        ->assertCanNotSeeTableRecords([$surat]);

    Livewire::test(ListOutgoingLetters::class)
        ->filterTable('status', LetterStatus::Cancelled->value)
        ->assertCanSeeTableRecords([$batal])
        ->assertCanNotSeeTableRecords([$surat, $nota]);

    Livewire::test(ListOutgoingLetters::class)
        ->filterTable('year', (int) now()->year)
        ->assertCanSeeTableRecords([$surat, $nota, $batal]);
});

it('mengekspor register XLSX sesuai saringan aktif', function () {
    $operator = createLetterOperator();
    $this->actingAs($operator);
    $surat = issueLetter($operator, ['subject' => 'Surat pertama']);
    issueLetter($operator, ['document_type_id' => typeId('ND'), 'subject' => 'Nota internal']);

    $page = Livewire::test(ListOutgoingLetters::class)->filterTable('document_type_id', typeId('S'));

    expect($page->instance()->currentRegisterFilter())->toMatchArray(['document_type_id' => (string) typeId('S')]);

    $page->callAction('export')->assertFileDownloaded();

    $export = app(ExportLetterRegister::class)($operator, RegisterFilter::fromArray($page->instance()->currentRegisterFilter()));
    $rows = readRegisterXlsx($export['contents']);

    expect($export['rows'])->toBe(1)
        ->and($rows[0])->toBe(array_values(__('persuratan.register.columns')))
        ->and($rows[1][0])->toBe($surat->full_number)
        ->and($rows[1][5])->toBe('Surat pertama')
        ->and($rows[1][10])->toBe('Terpakai');

    $event = AppEvent::query()->where('event_type', 'surat.register.exported')->latest('id')->first();
    expect($event->metadata)->toEqual(['rows' => 1, 'filters' => ['document_type_id' => typeId('S')]]);
});

it('menolak ekspor dan penerbitan oleh pegawai biasa', function () {
    $employee = createUserWithRole('pegawai');

    expect(fn () => app(ExportLetterRegister::class)($employee, new RegisterFilter))
        ->toThrow(AuthorizationException::class);

    $this->actingAs($employee)->get(route('filament.persuratan.resources.register.index'))->assertForbidden();
});
