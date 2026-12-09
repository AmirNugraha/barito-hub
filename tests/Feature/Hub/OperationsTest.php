<?php

use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\Service;
use App\Shared\Console\HealthCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
| AC12 (sejauh bisa diuji otomatis): beranda ringan dan cepat, cron dan
| antrean terjadwal, dan hub:health melaporkan kondisi operasional.
| Target 2 detik dari jaringan kantor diukur manual saat UAT.
*/

it('beranda dengan 6 layanan dan 20 aplikasi memakai paling banyak 15 kueri dan di bawah 500 ms', function () {
    seedReferenceData();

    Service::factory()->count(6)->create()->each(function (Service $service, int $index): void {
        Application::factory()->count($index < 2 ? 4 : 3)->for($service)->create();
    });

    expect(Application::query()->count())->toBe(20);

    // Pemanasan: kompilasi view dan isi cache katalog, seperti server yang sudah berjalan.
    $this->get('/')->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $started = hrtime(true);

    $this->get('/')->assertOk()->assertSeeText(Service::query()->first()?->name ?? '');

    $elapsedMs = (hrtime(true) - $started) / 1_000_000;
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBeLessThanOrEqual(15)
        ->and($elapsedMs)->toBeLessThan(500);
});

it('menjadwalkan antrean tiap menit tanpa proses yang berjalan terus, dan detak cron', function () {
    $events = collect(app(Schedule::class)->events());

    $queue = $events->first(fn ($event) => str_contains((string) $event->command, 'queue:work'));
    $heartbeat = $events->first(fn ($event) => $event->description === 'hub-heartbeat');

    expect($queue?->expression)->toBe('* * * * *')
        ->and((string) $queue?->command)->toContain('--stop-when-empty')->toContain('--max-time=50')
        ->and($heartbeat?->expression)->toBe('* * * * *');

    $heartbeat->run(app());

    expect(Cache::get(HealthCommand::HEARTBEAT_KEY))->toBeString();
});

it('hub:health gagal bila cron, backup, atau rekap belum berjalan', function () {
    Storage::fake('backups');

    $this->artisan('hub:health')
        ->expectsOutputToContain('Belum ada arsip backup.')
        ->expectsOutputToContain('schedule:run tidak berjalan')
        ->assertFailed();
});

it('hub:health lulus setelah backup terenkripsi, cron, dan rekap berjalan', function () {
    Storage::fake('backups');
    Storage::fake('local');
    config(['backup.backup.password' => 'rahasia-uji']);

    Storage::disk('backups')->put(config('backup.backup.name').'/barito-hub-'.now()->format('Y-m-d-H-i-s').'.zip', 'arsip');
    Cache::put(HealthCommand::HEARTBEAT_KEY, now()->toIso8601String());
    $this->artisan('hub:rollup-daily')->assertSuccessful();

    $this->artisan('hub:health')
        ->expectsOutputToContain('terenkripsi')
        ->doesntExpectOutputToContain('GAGAL')
        ->assertSuccessful();
});

it('hub:health melaporkan backup tanpa enkripsi dan APP_DEBUG menyala di production', function () {
    Storage::fake('backups');
    config(['backup.backup.password' => null, 'app.debug' => true]);
    app()->detectEnvironment(fn () => 'production');

    Storage::disk('backups')->put(config('backup.backup.name').'/barito-hub-'.now()->format('Y-m-d-H-i-s').'.zip', 'arsip');

    $this->artisan('hub:health')
        ->expectsOutputToContain('arsip tidak terenkripsi')
        ->expectsOutputToContain('APP_DEBUG menyala di production')
        ->assertFailed();
});
