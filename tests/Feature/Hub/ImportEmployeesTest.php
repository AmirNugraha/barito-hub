<?php

use App\Modules\Hub\Actions\Users\ImportEmployees;
use App\Modules\Hub\Filament\Resources\Users\Pages\ListUsers;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    seedReferenceData();
    Filament::setCurrentPanel('admin');
});

function csvFile(string $content): string
{
    $path = tempnam(sys_get_temp_dir(), 'csv').'.csv';
    file_put_contents($path, $content);

    return $path;
}

it('mengimpor baris valid, memperbarui email yang sudah ada, dan melaporkan baris gagal', function () {
    $admin = createAdministrator();
    $existing = createUserWithRole('pimpinan', ['email' => 'lama@example.com', 'name' => 'Nama Lama']);

    $csv = "\xEF\xBB\xBFnama;nip;email;kode_unit\n"
        ."Budi Santoso;199001012020121001;Budi@Example.com;rhl\n"
        ."Nama Baru;;lama@example.com;PE\n"
        ."Tanpa Email;;;TU\n"
        ."Salah NIP;123;salah.nip@example.com;TU\n"
        ."Unit Asing;;unit@example.com;XYZ\n"
        ."Budi Ganda;;budi@example.com;RHL\n"
        ."\n";

    $report = app(ImportEmployees::class)($admin, csvFile($csv));

    expect($report->created)->toBe(1)
        ->and($report->updated)->toBe(1)
        ->and(array_column($report->failures, 'line'))->toBe([4, 5, 6, 7]);

    $budi = User::query()->where('email', 'budi@example.com')->sole();
    expect($budi->nip)->toBe('199001012020121001')
        ->and($budi->unit_id)->toBe(Unit::query()->where('code', 'RHL')->value('id'))
        ->and($budi->getRoleNames()->all())->toBe(['pegawai']);

    expect($existing->fresh())
        ->name->toBe('Nama Baru')
        ->unit_id->toBe(Unit::query()->where('code', 'PE')->value('id'))
        ->and($existing->fresh()->getRoleNames()->all())->toBe(['pimpinan']);

    expect($report->failuresCsv())->toContain('baris,email,kesalahan')->toContain('6,unit@example.com')
        ->and(AppEvent::query()->where('event_type', 'user.imported')->sole()->metadata)
        ->toEqual(['created' => 1, 'updated' => 1, 'failed' => 4]);
});

it('menolak NIP yang sudah dipakai pegawai lain', function () {
    $admin = createAdministrator();
    User::factory()->create(['nip' => '199001012020121001']);

    $report = app(ImportEmployees::class)($admin, csvFile("nama,nip,email,kode_unit\nX,199001012020121001,x@example.com,TU\n"));

    expect($report->created)->toBe(0)->and($report->failures[0]['errors'])->toContain(__('hub.users.import.nip_taken'));
});

it('menolak berkas tanpa kolom yang diwajibkan', function () {
    app(ImportEmployees::class)(createAdministrator(), csvFile("name,email\nX,x@example.com\n"));
})->throws(ValidationException::class);

it('hanya boleh dijalankan administrator', function () {
    app(ImportEmployees::class)(createUserWithRole(User::ROLE_SERVICE_OPERATOR), csvFile("nama,nip,email,kode_unit\n"));
})->throws(AuthorizationException::class);

it('mengimpor lewat tombol Impor CSV di panel dan menghapus berkas unggahan', function () {
    Storage::fake('local');
    $this->actingAs(createAdministrator());
    $file = UploadedFile::fake()->createWithContent('pegawai.csv', "nama,nip,email,kode_unit\nSiti,,siti@example.com,TU\nGagal,,,TU\n");

    Livewire::test(ListUsers::class)
        ->callAction('importCsv', data: ['file' => $file])
        ->assertHasNoActionErrors()
        ->assertNotified()
        ->assertSet('importFailuresCsv', fn (?string $csv): bool => str_contains((string) $csv, 'kesalahan'));

    expect(User::query()->where('email', 'siti@example.com')->exists())->toBeTrue()
        ->and(Storage::disk('local')->allFiles('imports'))->toBe([]);
});
