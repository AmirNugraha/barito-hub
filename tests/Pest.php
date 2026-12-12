<?php

use App\Modules\Bmn\Actions\BorrowItem;
use App\Modules\Bmn\Actions\RegisterItem;
use App\Modules\Bmn\Data\ItemData;
use App\Modules\Bmn\Data\LoanData;
use App\Modules\Bmn\database\seeders\BmnSeeder;
use App\Modules\Bmn\Models\Category;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Loan;
use App\Modules\Bmn\Models\Location;
use App\Modules\Hub\Models\Service;
use App\Modules\Persuratan\Actions\IssueLetterNumber;
use App\Modules\Persuratan\Data\IssueNumberData;
use App\Modules\Persuratan\database\seeders\PersuratanSeeder;
use App\Modules\Persuratan\Models\Classification;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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

    if (in_array($role, [User::ROLE_ADMINISTRATOR, User::ROLE_SERVICE_OPERATOR, User::ROLE_LETTER_OPERATOR, User::ROLE_BMN_OPERATOR], true)) {
        $factory = $factory->withTwoFactor();
    }

    return $factory->create($attributes);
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
