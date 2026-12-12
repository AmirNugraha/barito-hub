<?php

use App\Modules\Persuratan\Enums\LetterChannel;
use App\Modules\Persuratan\Enums\LetterStatus;
use App\Modules\Persuratan\Models\Classification;
use App\Modules\Persuratan\Models\Counter;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\NumberFormat;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/*
| AC09: penerbitan nomor surat keluar. Urutan per jenis naskah, mulai dari 1
| tiap tahun, hanya Operator Persuratan aktif, dan app_events tanpa perihal.
| Tes konkurensi dengan MySQL sungguhan ada di tests/Concurrency.
*/

beforeEach(function () {
    $this->travelTo('2026-12-11 09:00:00');
    seedPersuratan();
    $this->operator = createLetterOperator();
});

it('menerbitkan nomor pertama sesuai pola bawaan dan mencatat register', function () {
    $letter = issueLetter($this->operator, ['srikandi_ref' => 'SRK-2026-0001']);

    expect($letter->full_number)->toBe('S.1/KEU.01.03/TU/XII/2026')
        ->and($letter->sequence)->toBe(1)
        ->and($letter->year)->toBe(2026)
        ->and($letter->status)->toBe(LetterStatus::Used)
        ->and($letter->channel)->toBe(LetterChannel::Srikandi)
        ->and($letter->srikandi_ref)->toBe('SRK-2026-0001')
        ->and($letter->operator_id)->toBe($this->operator->id)
        ->and($letter->letter_date->toDateString())->toBe('2026-12-11')
        ->and(Counter::query()->where('document_type_id', typeId('S'))->where('year', 2026)->value('last_number'))->toBe(1);
});

it('nomor berurutan dan terpisah per jenis naskah', function () {
    $numbers = [
        issueLetter($this->operator)->full_number,
        issueLetter($this->operator)->full_number,
        issueLetter($this->operator, ['document_type_id' => typeId('ND'), 'channel' => 'non_srikandi'])->full_number,
        issueLetter($this->operator, ['unit_id' => Unit::query()->where('code', 'RHL')->value('id')])->full_number,
    ];

    expect($numbers)->toBe([
        'S.1/KEU.01.03/TU/XII/2026',
        'S.2/KEU.01.03/TU/XII/2026',
        'ND.1/KEU.01.03/TU/XII/2026',
        'S.3/KEU.01.03/RHL/XII/2026',
    ]);
});

it('nomor urut mulai dari 1 di tahun baru, sedangkan nomor susulan tahun lalu melanjutkan urutannya', function () {
    issueLetter($this->operator);
    issueLetter($this->operator);

    $this->travelTo('2027-01-02 08:00:00');

    $newYear = issueLetter($this->operator, ['letter_date' => '2027-01-02']);
    $backdated = issueLetter($this->operator, ['letter_date' => '2026-12-31']);

    expect($newYear->full_number)->toBe('S.1/KEU.01.03/TU/I/2027')
        ->and($newYear->year)->toBe(2027)
        ->and($backdated->full_number)->toBe('S.3/KEU.01.03/TU/XII/2026')
        ->and(Counter::query()->where('document_type_id', typeId('S'))->orderBy('year')->pluck('last_number', 'year')->all())
        ->toBe([2026 => 3, 2027 => 1]);
});

it('menolak tanggal surat di luar tahun berjalan dan tahun sebelumnya', function (string $date) {
    expect(fn () => issueLetter($this->operator, ['letter_date' => $date]))->toThrow(ValidationException::class);
    expect(OutgoingLetter::query()->count())->toBe(0);
})->with(['2024-12-31', '2027-01-01', '11-12-2026', 'bukan tanggal']);

it('menolak masukan wajib yang kosong, jalur tidak dikenal, dan referensi SRIKANDI terlalu panjang', function (array $overrides, string $field) {
    try {
        issueLetter($this->operator, $overrides);
        $this->fail('ValidationException tidak dilempar');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field);
    }
})->with([
    'perihal kosong' => [['subject' => '   '], 'subject'],
    'tujuan kosong' => [['recipient' => ''], 'recipient'],
    'penandatangan kosong' => [['signatory' => null], 'signatory'],
    'jalur asing' => [['channel' => 'email'], 'channel'],
    'referensi panjang' => [['srikandi_ref' => str_repeat('x', 101)], 'srikandi_ref'],
    'jenis tidak ada' => [['document_type_id' => 9999], 'document_type_id'],
]);

it('menolak jenis naskah, klasifikasi, atau seksi yang nonaktif', function (Closure $deactivate, string $field) {
    $deactivate();

    try {
        issueLetter($this->operator);
        $this->fail('ValidationException tidak dilempar');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($field);
    }

    expect(Counter::query()->sum('last_number'))->toBe(0);
})->with([
    'jenis' => [fn () => DocumentType::query()->where('code', 'S')->update(['is_active' => false]), 'document_type_id'],
    'format' => [fn () => NumberFormat::query()->update(['is_active' => false]), 'document_type_id'],
    'klasifikasi' => [fn () => Classification::query()->where('code', 'KEU.01.03')->update(['is_active' => false]), 'classification_id'],
    'seksi' => [fn () => Unit::query()->where('code', 'TU')->update(['is_active' => false]), 'unit_id'],
]);

it('hanya Operator Persuratan aktif yang boleh menerbitkan nomor', function (Closure $makeUser) {
    expect(fn () => issueLetter($makeUser()))->toThrow(AuthorizationException::class);
    expect(OutgoingLetter::query()->count())->toBe(0);
})->with([
    'pegawai' => fn () => createUserWithRole('pegawai'),
    'operator layanan' => fn () => createUserWithRole(User::ROLE_SERVICE_OPERATOR),
    'administrator' => fn () => createAdministrator(),
    'operator persuratan nonaktif' => fn () => createLetterOperator(['is_active' => false]),
]);

it('mencatat surat.number.issued ke app_events tanpa perihal dan tujuan', function () {
    $letter = issueLetter($this->operator, ['channel' => 'non_srikandi']);
    $event = AppEvent::query()->where('event_type', 'surat.number.issued')->sole();

    expect($event->module)->toBe('persuratan')
        ->and($event->metadata)->toEqual([
            'full_number' => $letter->full_number,
            'document_type' => 'S',
            'channel' => 'non_srikandi',
            'unit_id' => $letter->unit_id,
            'classification' => 'KEU.01.03',
        ])
        ->and(json_encode($event->getAttributes()))->not->toContain('Undangan rapat')->not->toContain('Kepala Dinas');
});

it('pola format yang rusak menggagalkan penerbitan tanpa memakai nomor', function () {
    NumberFormat::query()->update(['pattern' => '{urut}/{tahun}']);

    expect(fn () => issueLetter($this->operator))->toThrow(InvalidArgumentException::class)
        ->and(Counter::query()->where('document_type_id', typeId('S'))->value('last_number'))->toBe(0)
        ->and(OutgoingLetter::query()->count())->toBe(0);
});

it('basis data menolak full_number ganda dan urutan ganda per jenis dan tahun', function () {
    $letter = issueLetter($this->operator);
    $copy = collect($letter->getAttributes())->except(['id', 'created_at', 'updated_at'])->all();

    expect(fn () => OutgoingLetter::query()->insert([...$copy, 'sequence' => 99]))->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => OutgoingLetter::query()->insert([...$copy, 'full_number' => 'LAIN']))->toThrow(UniqueConstraintViolationException::class);
});

it('baris register tidak bisa dihapus lewat Eloquent', function () {
    $letter = issueLetter($this->operator);

    expect(fn () => $letter->delete())->toThrow(LogicException::class)
        ->and(OutgoingLetter::query()->count())->toBe(1);
});
