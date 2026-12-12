<?php

use App\Modules\Hub\Actions\Reports\GenerateMonthlyReports;
use App\Modules\Hub\Filament\Pages\MonthlyReports;
use App\Modules\Hub\Models\MonthlyReport;
use App\Shared\Data\ReportPeriod;
use App\Shared\Enums\FileCategory;
use App\Shared\Enums\FileClassification;
use App\Shared\Models\AppEvent;
use App\Shared\Models\StoredFile;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use App\Shared\Support\PublicId;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;

/*
| AC18: laporan bulanan per seksi bisa diekspor XLSX. Berkas dibuat terjadwal
| (tanggal 1 pukul 07.00 WITA), klasifikasi terbatas, dan diunduh sesuai
| cakupan unit.
*/

beforeEach(function () {
    Storage::fake('local');
    seedLeaderReportData();
    Filament::setCurrentPanel('admin');
});

function generateReports(string $period = '2026-11', ?User $actor = null, bool $replace = true): array
{
    return app(GenerateMonthlyReports::class)(ReportPeriod::fromString($period), $actor, $replace);
}

function reportFor(string $period, ?string $unitCode): MonthlyReport
{
    $unitId = $unitCode === null ? null : (int) Unit::query()->where('code', $unitCode)->value('id');

    return MonthlyReport::query()
        ->whereDate('period', ReportPeriod::fromString($period)->start()->toDateString())
        ->where('scope_key', MonthlyReport::scopeKeyFor($unitId))
        ->sole();
}

/**
 * @return array<string, list<list<mixed>>> nama lembar => baris
 */
function readWorkbook(MonthlyReport $report): array
{
    $path = tempnam(sys_get_temp_dir(), 'tes');
    file_put_contents($path, Storage::disk('local')->get($report->file->path));

    $reader = new Reader;
    $reader->open($path);
    $sheets = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $sheets[$sheet->getName()][] = $row->toArray();
        }
    }

    $reader->close();
    unlink($path);

    return $sheets;
}

it('membuat rekap balai dan satu XLSX per unit aktif dengan klasifikasi terbatas', function () {
    Unit::query()->where('code', 'PK')->update(['is_active' => false]);

    $reports = generateReports();

    expect($reports)->toHaveCount(5)
        ->and($reports[0]->unit_id)->toBeNull()
        ->and(MonthlyReport::query()->count())->toBe(5);

    foreach ($reports as $report) {
        $file = $report->file;

        expect($file->category)->toBe(FileCategory::MonthlyReport)
            ->and($file->classification)->toBe(FileClassification::Restricted)
            ->and($file->fileable_type)->toBe($report->getMorphClass())
            ->and($file->fileable_id)->toBe($report->id)
            ->and($file->extension)->toBe('xlsx')
            ->and(Storage::disk('local')->exists($file->path))->toBeTrue();
    }

    expect(reportFor('2026-11', 'TU')->file->original_name)->toBe('Laporan bulanan TU 2026-11.xlsx');

    $event = AppEvent::query()->where('event_type', 'report.monthly.generated')->sole();
    expect($event->metadata)->toEqual(['period' => '2026-11', 'files' => 5, 'trigger' => 'manual']);
});

it('menulis satu lembar per sumber dan hanya data unit itu di berkas seksi', function () {
    generateReports();

    $tu = readWorkbook(reportFor('2026-11', 'TU'));
    $all = readWorkbook(reportFor('2026-11', null));

    expect(array_keys($tu))->toBe(['Pemakaian layanan', 'Nomor surat', 'BMN', 'Keterangan'])
        ->and($tu['Nomor surat'])->toBe([
            ['Seksi', 'Jenis naskah', 'Terpakai', 'Batal'],
            ['Subbagian Tata Usaha', 'S - Surat Dinas', 1, 1],
        ])
        ->and($tu['Pemakaian layanan'][1])->toBe(['Subbagian Tata Usaha', 'Layanan contoh', 5, 1, 6])
        ->and(json_encode($tu))->not->toContain('Rehabilitasi')
        ->and($tu['Keterangan'][1])->toBe(['Periode', 'November 2026'])
        ->and($all['BMN'][2])->toBe(['Seksi Rehabilitasi Hutan dan Lahan', 1, 0, 0, 0, 0, 0, 1, 450000])
        ->and(count($all['Nomor surat']))->toBe(3);
});

it('membuat ulang: berkas lama diganti dan dihapus, baris laporan tetap', function () {
    $admin = createAdministrator();
    generateReports();
    $before = reportFor('2026-11', 'TU');
    $oldFile = $before->file;

    $this->travelTo('2026-12-12 10:00:00');
    generateReports('2026-11', $admin);
    $after = reportFor('2026-11', 'TU');

    expect($after->id)->toBe($before->id)
        ->and($after->stored_file_id)->not->toBe($oldFile->id)
        ->and($after->generated_by)->toBe($admin->id)
        ->and(StoredFile::withTrashed()->find($oldFile->id)?->trashed())->toBeTrue()
        ->and(Storage::disk('local')->exists($oldFile->path))->toBeFalse()
        ->and(MonthlyReport::query()->count())->toBe(6)
        ->and(AppEvent::query()->where('event_type', 'file.deleted')->get()->pluck('metadata.reason')->unique()->all())->toBe(['replaced']);
});

it('melewati bulan yang sudah ada bila tidak diminta membuat ulang', function () {
    generateReports();

    expect(generateReports(replace: false))->toBe([])
        ->and(StoredFile::query()->count())->toBe(6);
});

it('menolak bulan berjalan, bulan mendatang, dan bulan yang terlalu lama', function (string $period) {
    expect(fn () => generateReports($period))->toThrow(ValidationException::class);
})->with(['2026-12', '2027-01', '2024-11']);

it('menerima bulan paling lama 24 bulan ke belakang', function () {
    expect(generateReports('2024-12'))->toHaveCount(6);
});

it('perintah hub:monthly-report menyiapkan bulan lalu dan aman dijalankan ulang', function () {
    $this->artisan('hub:monthly-report')
        ->expectsOutput(__('reports.console.generated', ['period' => '2026-11', 'count' => 6]))
        ->assertSuccessful();
    $this->artisan('hub:monthly-report')
        ->expectsOutput(__('reports.console.skipped', ['period' => '2026-11']))
        ->assertSuccessful();
    $this->artisan('hub:monthly-report --period=2026-10')->assertSuccessful();
    $this->artisan('hub:monthly-report --period=2026-10 --force')->assertSuccessful();
    $this->artisan('hub:monthly-report --period=2026-12')->assertFailed();
    $this->artisan('hub:monthly-report --period=bulan-lalu')->assertExitCode(2);

    expect(MonthlyReport::query()->count())->toBe(12)
        ->and(AppEvent::query()->where('event_type', 'report.monthly.generated')->count())->toBe(3)
        ->and(AppEvent::query()->where('event_type', 'report.monthly.generated')->first()?->metadata['trigger'])->toBe('command');
});

it('menjadwalkan laporan tiap tanggal 1 pukul 07.00 WITA', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'hub:monthly-report'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 7 1 * *')
        ->and(config('app.timezone'))->toBe('Asia/Makassar');
});

it('mengizinkan unduh hanya sesuai cakupan unit dan mencatat kejadiannya', function () {
    generateReports();
    $tu = reportFor('2026-11', 'TU');
    $rhl = reportFor('2026-11', 'RHL');
    $all = reportFor('2026-11', null);
    $url = fn (MonthlyReport $report): string => signedRoute('reports.monthly.download', ['report' => $report->public_id]);

    $head = createLeader('TU');
    $this->actingAs($head)->get($url($tu))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->get($url($rhl))->assertForbidden();
    $this->get($url($all))->assertForbidden();

    $this->actingAs(createLeader('PIMP'))->get($url($all))->assertOk();
    $this->actingAs(createAdministrator())->get($url($rhl))->assertOk();
    $this->actingAs(createUserWithRole('pegawai', ['unit_id' => $tu->unit_id]))->get($url($tu))->assertForbidden();
    $this->actingAs(User::factory()->withRole(User::ROLE_LEADER)->create(['unit_id' => $tu->unit_id]))->get($url($tu))->assertForbidden();
    $this->actingAs($head)->get(signedRoute('reports.monthly.download', ['report' => PublicId::generate()]))->assertNotFound();

    $event = AppEvent::query()->where('event_type', 'report.monthly.downloaded')->where('actor_id', $head->id)->sole();
    expect($event->metadata)->toEqual(['period' => '2026-11', 'scope_key' => 'unit-'.$tu->unit_id]);
});

it('mengarahkan tamu yang mengunduh laporan ke halaman masuk', function () {
    generateReports();

    $this->get(signedRoute('reports.monthly.download', ['report' => reportFor('2026-11', 'TU')->public_id]))->assertRedirect('/masuk');
});

it('menolak unduh lewat rute berkas umum bagi pimpinan', function () {
    generateReports();

    $this->actingAs(createLeader('TU'))->get(reportFor('2026-11', 'TU')->file->url())->assertForbidden();
});

it('menampilkan hanya laporan dalam cakupan di halaman Laporan bulanan', function () {
    generateReports();
    $this->actingAs(createLeader('TU'));

    Livewire::test(MonthlyReports::class)
        ->assertCanSeeTableRecords([reportFor('2026-11', 'TU')])
        ->assertCanNotSeeTableRecords([reportFor('2026-11', 'RHL'), reportFor('2026-11', null)])
        ->assertActionHidden('regenerate');
});

it('membuat ulang laporan bulan lain dari halaman Laporan bulanan untuk pimpinan balai', function () {
    $leader = createLeader('PIMP');
    $this->actingAs($leader);

    Livewire::test(MonthlyReports::class)
        ->assertActionVisible('regenerate')
        ->callAction('regenerate', ['period' => '2026-10'])
        ->assertHasNoActionErrors()
        ->assertNotified();

    expect(reportFor('2026-10', null)->generated_by)->toBe($leader->id)
        ->and(AppEvent::query()->where('event_type', 'report.monthly.generated')->sole()->metadata['trigger'])->toBe('manual');
});

it('menolak halaman Laporan bulanan untuk operator dan pegawai', function (string $role) {
    $this->actingAs(createUserWithRole($role));

    $this->get(MonthlyReports::getUrl())->assertForbidden();
})->with([User::ROLE_SERVICE_OPERATOR, 'pegawai']);
