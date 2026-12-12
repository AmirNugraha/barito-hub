<?php

use App\Modules\Bmn\Actions\BorrowItem;
use App\Modules\Bmn\Actions\RecordRepair;
use App\Modules\Bmn\Actions\RegisterItem;
use App\Modules\Bmn\Actions\UpdateRepairStatus;
use App\Modules\Bmn\Data\ItemData;
use App\Modules\Bmn\Data\LoanData;
use App\Modules\Bmn\Data\RepairData;
use App\Modules\Bmn\Data\RepairProgressData;
use App\Modules\Bmn\database\seeders\BmnSeeder;
use App\Modules\Bmn\Models\Category;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Loan;
use App\Modules\Bmn\Models\Location;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Modules\Persuratan\Actions\CancelLetterNumber;
use App\Modules\Persuratan\Actions\IssueLetterNumber;
use App\Modules\Persuratan\Actions\Templates\CreateTemplate;
use App\Modules\Persuratan\Data\IssueNumberData;
use App\Modules\Persuratan\Data\TemplateData;
use App\Modules\Persuratan\database\seeders\PersuratanSeeder;
use App\Modules\Persuratan\Models\Classification;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Modules\Persuratan\Models\Template;
use App\Modules\Persuratan\Models\TemplateCategory;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use App\Shared\Support\SignedLink;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Konfigurasi Pest
|--------------------------------------------------------------------------
|
| Tes Feature memakai aplikasi Laravel dan database SQLite in-memory yang
| dimigrasi ulang untuk setiap tes. Tes Unit dan Arch berjalan tanpa database.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

// Tes konkurensi: MySQL sungguhan tanpa transaksi tes, agar data terlihat oleh proses pekerja
// (migrasi dan pembersihan diatur di tests/Concurrency).
pest()->extend(TestCase::class)->in('Concurrency');

/*
|--------------------------------------------------------------------------
| Fungsi bantu
|--------------------------------------------------------------------------
*/

/**
 * Tautan unduh bertanda tangan seperti yang dibentuk halaman (ADR 0011).
 *
 * @param  array<string, mixed>  $parameters
 */
function signedRoute(string $name, array $parameters): string
{
    return SignedLink::route($name, $parameters);
}

function seedReferenceData(): void
{
    test()->seed([UnitSeeder::class, RoleSeeder::class]);
}

function createAdministrator(array $attributes = []): User
{
    test()->seed(RoleSeeder::class);

    // Panel /admin mewajibkan TOTP (AC07); pengguna panel di tes sudah mengaktifkannya.
    return User::factory()->administrator()->withTwoFactor()->create($attributes);
}

function createUserWithRole(string $role, array $attributes = []): User
{
    test()->seed(RoleSeeder::class);

    $factory = User::factory()->withRole($role);

    if (in_array($role, [User::ROLE_ADMINISTRATOR, User::ROLE_SERVICE_OPERATOR, User::ROLE_LETTER_OPERATOR, User::ROLE_BMN_OPERATOR, User::ROLE_LEADER], true)) {
        $factory = $factory->withTwoFactor();
    }

    return $factory->create($attributes);
}

/**
 * Pimpinan di unit berkode $unitCode (PIMP = pimpinan balai, melihat semua seksi).
 */
function createLeader(string $unitCode, array $attributes = []): User
{
    return createUserWithRole(User::ROLE_LEADER, array_merge([
        'unit_id' => Unit::query()->where('code', $unitCode)->value('id'),
    ], $attributes));
}

function createServiceOperator(Service ...$services): User
{
    $operator = createUserWithRole(User::ROLE_SERVICE_OPERATOR);

    foreach ($services as $service) {
        $service->operators()->attach($operator);
    }

    return $operator;
}

/*
| Persuratan: data awal (format, jenis naskah, unit) dan tiga kode klasifikasi
| contoh. Kode contoh hanya untuk tes; isi resmi berasal dari CSV staf TU.
*/
function seedPersuratan(): void
{
    seedReferenceData();
    test()->seed(PersuratanSeeder::class);

    $keu = Classification::query()->firstOrCreate(['code' => 'KEU'], ['name' => 'Keuangan', 'level' => 1]);
    $keu01 = Classification::query()->firstOrCreate(['code' => 'KEU.01'], ['name' => 'Anggaran', 'parent_id' => $keu->id, 'level' => 2]);
    Classification::query()->firstOrCreate(['code' => 'KEU.01.03'], ['name' => 'Pelaksanaan anggaran', 'parent_id' => $keu01->id, 'level' => 3]);
}

function createLetterOperator(array $attributes = []): User
{
    return createUserWithRole(User::ROLE_LETTER_OPERATOR, $attributes);
}

/**
 * @return array<string, mixed>
 */
function letterInput(array $overrides = []): array
{
    return array_merge([
        'document_type_id' => DocumentType::query()->where('code', 'S')->value('id'),
        'classification_id' => Classification::query()->where('code', 'KEU.01.03')->value('id'),
        'unit_id' => Unit::query()->where('code', 'TU')->value('id'),
        'letter_date' => now()->toDateString(),
        'subject' => 'Undangan rapat koordinasi',
        'recipient' => 'Kepala Dinas Kehutanan Provinsi',
        'signatory' => 'Kepala Balai',
        'channel' => 'srikandi',
        'srikandi_ref' => null,
    ], $overrides);
}

function issueLetter(User $operator, array $overrides = []): OutgoingLetter
{
    return app(IssueLetterNumber::class)($operator, IssueNumberData::fromInput(letterInput($overrides)));
}

/**
 * DOCX tiruan: arsip ZIP sungguhan, agar pemeriksaan MIME (finfo) lolos.
 */
function fakeDocx(string $name = 'surat.docx', string $text = 'Isi template'): UploadedFile
{
    $path = sys_get_temp_dir().'/hub-test-'.Str::uuid7().'.docx';
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.$text.'</w:t></w:r></w:p></w:body></w:document>');
    $zip->close();

    $contents = (string) file_get_contents($path);
    unlink($path);

    return UploadedFile::fake()->createWithContent($name, $contents);
}

function createTemplate(User $operator, array $overrides = [], ?UploadedFile $file = null): Template
{
    $category = TemplateCategory::query()->firstOrCreate(['name' => 'Surat dinas']);

    return app(CreateTemplate::class)($operator, TemplateData::fromInput(array_merge([
        'category_id' => $category->id,
        'title' => 'Undangan rapat',
        'description' => null,
        'is_active' => true,
    ], $overrides)), $file ?? fakeDocx());
}

function typeId(string $code): int
{
    return (int) DocumentType::query()->where('code', $code)->value('id');
}

/*
| BMN: kategori dari seeder, dua lokasi contoh (khusus tes), dan pendaftaran
| barang lewat Action agar kode inventaris dan riwayat lokasi ikut terbentuk.
*/
function seedBmn(): void
{
    seedReferenceData();
    test()->seed(BmnSeeder::class);

    Location::query()->firstOrCreate(['building' => 'Gedung Utama', 'room' => 'Ruang TU']);
    Location::query()->firstOrCreate(['building' => 'Gedung Utama', 'room' => 'Gudang']);
}

function createBmnOperator(array $attributes = []): User
{
    return createUserWithRole(User::ROLE_BMN_OPERATOR, $attributes);
}

function locationId(string $room): int
{
    return (int) Location::query()->where('room', $room)->value('id');
}

/**
 * @return array<string, mixed>
 */
function itemInput(array $overrides = []): array
{
    return array_merge([
        'category_id' => Category::query()->where('name', 'Laptop')->value('id'),
        'location_id' => locationId('Ruang TU'),
        'unit_id' => Unit::query()->where('code', 'TU')->value('id'),
        'name' => 'Laptop operasional',
        'brand' => 'Merek contoh',
        'condition' => 'baik',
    ], $overrides);
}

function registerItem(User $operator, array $overrides = []): Item
{
    return app(RegisterItem::class)($operator, ItemData::fromInput(itemInput($overrides)));
}

function borrowItem(User $operator, Item $item, ?User $borrower = null, array $overrides = []): Loan
{
    $borrower ??= createUserWithRole('pegawai');

    return app(BorrowItem::class)($operator, $item, LoanData::fromInput(array_merge([
        'borrower_id' => $borrower->id,
        'purpose' => 'Survei lapangan persemaian',
        'due_at' => now()->addDays(3)->toDateString(),
    ], $overrides)));
}

/*
| S8a: data contoh lintas modul untuk dashboard pimpinan dan laporan bulanan.
| Waktu tes dibekukan pada 12-12-2026; bulan laporan November 2026. Angka yang
| diharapkan: lihat ringkasan di tests/Feature/Hub/LeaderReportSourcesTest.php.
*/
function seedLeaderReportData(): void
{
    test()->travelTo('2026-12-12 09:00:00');
    seedPersuratan();
    seedBmn();

    $tu = (int) Unit::query()->where('code', 'TU')->value('id');
    $rhl = (int) Unit::query()->where('code', 'RHL')->value('id');

    // Layanan: rekap harian (hari yang sudah lewat).
    $app = Application::factory()->for(Service::factory()->state(['name' => 'Layanan contoh']))->create();
    $click = fn (string $date, ?int $unitId, string $result, int $total) => DB::table('click_stats_daily')->insert([
        'date' => $date, 'service_id' => $app->service_id, 'application_id' => $app->id, 'unit_id' => $unitId,
        'source' => 'web', 'result' => $result, 'total' => $total,
    ]);
    $click('2026-11-05', $tu, 'allowed', 5);
    $click('2026-11-05', $tu, 'unit_denied', 1);
    $click('2026-11-20', $rhl, 'allowed', 3);
    $click('2026-11-21', null, 'allowed', 2);
    $click('2026-10-15', $tu, 'allowed', 7);

    // Persuratan: dua nomor TU (satu dibatalkan), satu RHL, satu TU di bulan Desember.
    $letters = createLetterOperator();
    issueLetter($letters, ['letter_date' => '2026-11-03']);
    $cancelled = issueLetter($letters, ['letter_date' => '2026-11-04']);
    app(CancelLetterNumber::class)($letters, $cancelled, 'Salah tujuan surat, nomor dibatalkan');
    issueLetter($letters, ['letter_date' => '2026-11-10', 'unit_id' => $rhl, 'document_type_id' => typeId('ND')]);
    issueLetter($letters, ['letter_date' => '2026-12-01']);

    // BMN: dua barang TU (satu rusak ringan, satu terlambat kembali), satu barang RHL
    // yang selesai diperbaiki pada November dengan biaya Rp450.000.
    $bmn = createBmnOperator();
    $laptop = registerItem($bmn, ['name' => 'Laptop TU']);
    registerItem($bmn, ['name' => 'Printer TU', 'condition' => 'rusak_ringan']);
    $camera = registerItem($bmn, ['name' => 'Kamera RHL', 'unit_id' => $rhl]);

    test()->travelTo('2026-11-15 10:00:00');
    $repair = app(RecordRepair::class)($bmn, $camera, RepairData::fromInput(['problem' => 'Lensa macet', 'technician_or_vendor' => 'Bengkel kamera']));
    test()->travelTo('2026-11-20 10:00:00');
    app(UpdateRepairStatus::class)($bmn, $repair, RepairProgressData::fromInput(['status' => 'selesai', 'action_taken' => 'Ganti motor lensa', 'cost' => '450000']));

    test()->travelTo('2026-12-01 10:00:00');
    borrowItem($bmn, $laptop, null, ['due_at' => '2026-12-05']);

    test()->travelTo('2026-12-12 09:00:00');
}

/*
| Tes konkurensi (tests/Concurrency): MySQL sungguhan dan proses PHP paralel.
*/

/**
 * Melewati tes bila bukan MySQL, migrasi sekali per proses tes, lalu
 * mengosongkan tabel yang dipakai skenario (TRUNCATE semua tabel di MySQL jauh
 * lebih lambat; seeder idempoten).
 *
 * @param  list<string>  $tables  urut dari anak ke induk
 */
function prepareConcurrencyDatabase(array $tables): void
{
    if (DB::getDriverName() !== 'mysql') {
        test()->markTestSkipped('Tes konkurensi memerlukan MySQL (DB_CONNECTION=mysql).');
    }

    if (! RefreshDatabaseState::$migrated) {
        Artisan::call('migrate:fresh');
        RefreshDatabaseState::$migrated = true;
    }

    foreach ($tables as $table) {
        DB::table($table)->delete();
    }
}

/**
 * Menjalankan skrip pekerja (tests/Concurrency/{script}) secara paralel. Semua
 * pekerja menunggu barrier waktu yang sama (start_at, ditambah delay_ms bila ada).
 *
 * @param  list<array<string, mixed>>  $payloads
 * @return list<array<string, mixed>> keluaran JSON tiap pekerja; gagal bila kode keluar bukan 0
 */
function runWorkers(string $script, array $payloads, float $barrierSeconds = 10.0): array
{
    $startAt = microtime(true) + $barrierSeconds;
    $connection = config('database.default');
    $env = ['APP_ENV' => 'testing', 'DB_CONNECTION' => $connection];

    foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
        $env['DB_'.strtoupper($key)] = (string) config("database.connections.{$connection}.{$key}");
    }

    $processes = array_map(function (array $payload) use ($script, $startAt, $env): Process {
        $payload['start_at'] = $startAt + (int) ($payload['delay_ms'] ?? 0) / 1000;
        $process = new Process([PHP_BINARY, base_path('tests/Concurrency/'.$script), json_encode($payload, JSON_THROW_ON_ERROR)], base_path(), $env, null, 120);
        $process->start();

        return $process;
    }, $payloads);

    return array_map(function (Process $process): array {
        $process->wait();
        expect($process->getExitCode())->toBe(0, $process->getErrorOutput().$process->getOutput());

        return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }, $processes);
}
