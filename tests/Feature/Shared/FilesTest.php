<?php

use App\Modules\Hub\Settings\IdentitySettings;
use App\Shared\Actions\Files\DeleteStoredFile;
use App\Shared\Actions\Files\StoreUploadedFile;
use App\Shared\Enums\FileCategory;
use App\Shared\Enums\FileClassification;
use App\Shared\Models\AppEvent;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/*
| Unggahan dan unduhan berkas (BSSN kategori k): MIME dari isi berkas harus
| cocok dengan ekstensi, ukuran dibatasi, nama disimpan UUID di disk privat,
| dan unduhan lewat /berkas/{id} diperiksa StoredFilePolicy.
*/

beforeEach(function () {
    Storage::fake('local');
});

function storeFile(UploadedFile $upload, FileCategory $category = FileCategory::IdentityLogo, ?User $owner = null): StoredFile
{
    return app(StoreUploadedFile::class)($upload, $category, $owner);
}

function svgUpload(string $content, string $name = 'logo.svg'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

it('menyimpan gambar dengan nama UUID, SHA-256, dan klasifikasi kategori', function () {
    $admin = createAdministrator();
    $file = storeFile(UploadedFile::fake()->image('../../Logo Kantor.png', 40, 40), owner: $admin);

    expect($file->path)->toStartWith('identity_logo/')
        ->toEndWith($file->id.'.png')
        ->not->toContain('Logo')
        ->and($file->original_name)->toBe('Logo Kantor.png')
        ->and($file->mime)->toBe('image/png')
        ->and($file->classification)->toBe(FileClassification::Public)
        ->and($file->sha256)->toBe(hash('sha256', Storage::disk('local')->get($file->path)))
        ->and($file->owner_id)->toBe($admin->id);

    Storage::disk('local')->assertExists($file->path);

    expect(AppEvent::query()->where('event_type', 'file.uploaded')->sole()->metadata)
        ->toEqual(['category' => 'identity_logo', 'mime' => 'image/png', 'size' => $file->size]);
});

it('menolak berkas yang isinya tidak cocok dengan ekstensinya', function (UploadedFile $upload) {
    storeFile($upload);
})->with([
    'PHP berekstensi png' => fn () => UploadedFile::fake()->createWithContent('logo.png', "<?php echo 'halo';\n"),
    'HTML berekstensi svg' => fn () => svgUpload("<!doctype html>\n<html><body><script>alert(1)</script></body></html>"),
    'ekstensi php' => fn () => UploadedFile::fake()->createWithContent('logo.php', 'x'),
    'ekstensi ganda' => fn () => UploadedFile::fake()->createWithContent('logo.png.php', 'x'),
    'teks berekstensi jpg' => fn () => UploadedFile::fake()->createWithContent('logo.jpg', 'bukan gambar'),
])->throws(ValidationException::class);

it('menolak berkas melebihi batas ukuran kategori', function () {
    storeFile(UploadedFile::fake()->createWithContent('logo.png', str_repeat('a', 1025 * 1024)));
})->throws(ValidationException::class, 'melebihi batas 1024 KB');

it('membersihkan SVG sebelum disimpan dan menolak SVG berbahaya yang tidak sah', function () {
    $file = storeFile(svgUpload('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><rect width="5" height="5"/></svg>'));

    $stored = Storage::disk('local')->get($file->path);

    expect($stored)->not->toContain('alert')->toContain('<rect')
        ->and($file->mime)->toBe('image/svg+xml');

    expect(fn () => storeFile(svgUpload('<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg">&e;</svg>')))
        ->toThrow(ValidationException::class);
});

it('tamu boleh mengunduh berkas umum dengan header aman', function () {
    $png = storeFile(UploadedFile::fake()->image('logo.png', 20, 20));
    $svg = storeFile(svgUpload('<svg xmlns="http://www.w3.org/2000/svg"><rect width="1" height="1"/></svg>'));

    $this->get(signedRoute('files.show', ['file' => $png->id]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $response = $this->get(signedRoute('files.show', ['file' => $svg->id]))->assertOk();

    expect($response->headers->get('Content-Security-Policy'))->toBe("default-src 'none'; style-src 'unsafe-inline'; sandbox")
        ->and($response->streamedContent())->toContain('<rect');

    // Unduhan berkas umum tidak membanjiri catatan kejadian.
    expect(AppEvent::query()->where('event_type', 'file.downloaded')->count())->toBe(0);
});

it('berkas internal hanya untuk pegawai aktif, terbatas hanya untuk pemilik dan administrator', function () {
    seedReferenceData();
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $inactive = User::factory()->create(['is_active' => false]);
    $admin = createAdministrator();

    $internal = storeFile(UploadedFile::fake()->image('a.png', 10, 10), owner: $owner);
    $internal->forceFill(['classification' => FileClassification::Internal])->save();
    $restricted = storeFile(UploadedFile::fake()->createWithContent('pegawai.csv', "nama,email\nA,a@example.com\n"), FileCategory::EmployeeImport, $owner);

    expect($restricted->classification)->toBe(FileClassification::Restricted);

    $this->get(signedRoute('files.show', ['file' => $internal->id]))->assertRedirect(route('login'));
    $this->get(signedRoute('files.show', ['file' => $restricted->id]))->assertRedirect(route('login'));

    $this->actingAs($other)->get(signedRoute('files.show', ['file' => $internal->id]))->assertOk();
    $this->actingAs($other)->get(signedRoute('files.show', ['file' => $restricted->id]))->assertForbidden();
    $this->actingAs($inactive)->get(signedRoute('files.show', ['file' => $internal->id]))->assertForbidden();

    $this->actingAs($owner)->get(signedRoute('files.show', ['file' => $restricted->id]))
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename=pegawai.csv')
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs($admin)->get(signedRoute('files.show', ['file' => $restricted->id]))->assertOk();

    expect(AppEvent::query()->where('event_type', 'file.downloaded')->count())->toBe(3);
});

it('mengembalikan 404 untuk id tidak sah, tidak dikenal, atau berkas terhapus', function () {
    $file = storeFile(UploadedFile::fake()->image('logo.png', 10, 10));

    $this->get(signedRoute('files.show', ['file' => 'bukan-uuid']))->assertNotFound();
    $this->get(signedRoute('files.show', ['file' => Str::uuid7()]))->assertNotFound();
    $this->get('/berkas/..%2F..%2F.env')->assertNotFound();

    app(DeleteStoredFile::class)($file);

    Storage::disk('local')->assertMissing($file->path);
    expect(StoredFile::withTrashed()->find($file->id)?->trashed())->toBeTrue();
    $this->get(signedRoute('files.show', ['file' => $file->id]))->assertNotFound();
});

it('membatasi laju unduhan berkas', function () {
    $file = storeFile(UploadedFile::fake()->image('logo.png', 10, 10));

    for ($i = 0; $i < 120; $i++) {
        $this->get(signedRoute('files.show', ['file' => $file->id]));
    }

    $this->get(signedRoute('files.show', ['file' => $file->id]))->assertTooManyRequests();
});

it('hanya kontrak FileStorage yang memakai disk berkas secara langsung', function () {
    $offenders = collect(File::allFiles(app_path()))
        ->filter(fn (SplFileInfo $file) => str_contains($file->getContents(), 'Storage::disk('))
        ->map(fn (SplFileInfo $file) => str_replace('\\', '/', $file->getRelativePathname()))
        ->sort()->values()->all();

    // ListUsers: berkas impor sementara; HealthCommand: uji tulis disk (bukan isi stored_files).
    expect($offenders)->toBe([
        'Modules/Hub/Filament/Resources/Users/Pages/ListUsers.php',
        'Shared/Console/HealthCommand.php',
        'Shared/Files/LocalFileStorage.php',
    ]);
});

it('hub:prune-files menghapus berkas yatim > 24 jam, tetapi menyimpan yang baru, dirujuk, atau terikat', function () {
    $this->travelTo(now()->subHours(25));
    $orphan = storeFile(UploadedFile::fake()->image('batal.png', 10, 10));
    $logo = storeFile(UploadedFile::fake()->image('logo.png', 10, 10));
    $attached = storeFile(UploadedFile::fake()->image('lampiran.png', 10, 10));
    $attached->forceFill(['fileable_type' => 'contoh', 'fileable_id' => 1])->save();
    $this->travelBack();

    $fresh = storeFile(UploadedFile::fake()->image('baru.png', 10, 10));
    $identity = app(IdentitySettings::class);
    $identity->logo_file_id = $logo->id;
    $identity->save();

    $this->artisan('hub:prune-files')->expectsOutput(__('files.pruned', ['count' => 1]))->assertSuccessful();

    Storage::disk('local')->assertMissing($orphan->path);
    expect(StoredFile::withTrashed()->find($orphan->id)?->trashed())->toBeTrue()
        ->and(StoredFile::query()->pluck('id')->sort()->values()->all())
        ->toBe(collect([$logo->id, $attached->id, $fresh->id])->sort()->values()->all())
        ->and(AppEvent::query()->where('event_type', 'file.deleted')->sole()->metadata)
        ->toEqual(['category' => 'identity_logo', 'reason' => 'orphan']);

    // Dijalankan ulang tidak menghapus apa pun lagi.
    $this->artisan('hub:prune-files')->expectsOutput(__('files.pruned', ['count' => 0]))->assertSuccessful();
});

it('menjadwalkan hub:prune-files pukul 02.15', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'hub:prune-files'));

    expect($event?->expression)->toBe('15 2 * * *');
});
