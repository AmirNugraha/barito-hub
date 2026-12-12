<?php

namespace App\Shared\Providers;

use App\Shared\Console\HealthCommand;
use App\Shared\Console\PruneFilesCommand;
use App\Shared\Console\PruneLogsCommand;
use App\Shared\Console\RollupDailyCommand;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Contracts\FileStorage;
use App\Shared\Events\DatabaseEventRecorder;
use App\Shared\Events\RecordAppEvent;
use App\Shared\Events\RecordBackupEvent;
use App\Shared\Files\LocalFileStorage;
use App\Shared\Support\IdentifierHasher;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Layanan bersama yang dipakai semua modul: pencatat kejadian, penyimpanan berkas,
 * retensi log, backup, dan penyamar pengenal pribadi.
 */
final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EventRecorder::class, DatabaseEventRecorder::class);
        $this->app->bind(FileStorage::class, fn (): FileStorage => new LocalFileStorage((string) config('hub.files_disk', 'local')));

        $this->app->singleton(IdentifierHasher::class, function (): IdentifierHasher {
            /** @var string $key */
            $key = config('app.key');

            return new IdentifierHasher($key);
        });
    }

    public function boot(): void
    {
        Event::listen(RecordAppEvent::EVENTS, RecordAppEvent::class);
        Event::listen(RecordBackupEvent::EVENTS, RecordBackupEvent::class);

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        RateLimiter::for('files', fn (Request $request): Limit => Limit::perMinute(120)->by(
            $request->user() !== null ? 'files|user|'.$request->user()->getAuthIdentifier() : 'files|ip|'.$request->ip(),
        ));

        $this->configureTrustedProxies();
        $this->configureSchedule();
    }

    /**
     * Proxy tepercaya dari config/hub.php (TRUSTED_PROXIES). Kosong = tidak ada
     * proxy, sehingga header X-Forwarded-* dari klien diabaikan.
     */
    private function configureTrustedProxies(): void
    {
        $proxies = config('hub.trusted_proxies');

        if (! is_string($proxies) || trim($proxies) === '') {
            return;
        }

        TrustProxies::at(trim($proxies) === '*' ? '*' : array_values(array_filter(array_map(trim(...), explode(',', $proxies)))));
    }

    /**
     * Tugas terjadwal lintas modul. Satu cron schedule:run per menit di cPanel
     * menjalankan semuanya (WITA, config app.timezone).
     */
    private function configureSchedule(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([RollupDailyCommand::class, PruneLogsCommand::class, PruneFilesCommand::class, HealthCommand::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            // Detak cron untuk hub:health: bukti schedule:run berjalan tiap menit.
            $schedule->call(fn () => Cache::put(HealthCommand::HEARTBEAT_KEY, now()->toIso8601String(), now()->addDay()))
                ->everyMinute()
                ->name('hub-heartbeat');

            // Hosting tanpa Supervisor: antrean dikosongkan tiap menit lalu berhenti.
            $schedule->command('queue:work', ['--stop-when-empty', '--max-time=50', '--tries=3'])
                ->everyMinute()
                ->withoutOverlapping(5);

            // Backup harian terenkripsi: bersihkan arsip > 30 hari, buat arsip baru, lalu periksa kesehatannya.
            $schedule->command('backup:clean')->dailyAt('00:50')->withoutOverlapping();
            $schedule->command('backup:run')->dailyAt('01:00')->withoutOverlapping();
            $schedule->command('backup:monitor')->dailyAt('08:00');

            // Rekap harian permanen, lalu bersihkan log mentah yang melewati masa simpan (setelah backup).
            $schedule->command(RollupDailyCommand::class)->dailyAt('00:30')->withoutOverlapping();
            $schedule->command(PruneLogsCommand::class)->dailyAt('02:00')->withoutOverlapping();

            // Berkas unggahan yatim (form tidak disimpan) dihapus setelah 24 jam.
            $schedule->command(PruneFilesCommand::class)->dailyAt('02:15')->withoutOverlapping();
        });
    }
}
