<?php

namespace App\Shared\Console;

use App\Shared\Contracts\RetentionTarget;
use App\Shared\Retention\RollupLedger;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Backup\BackupDestination\BackupDestination;
use Throwable;

/**
 * Pemeriksaan kesehatan ringkas untuk staf IT (AC12): database, disk, backup
 * terakhir, cron, antrean, rekap harian, dan mode debug. Kode keluar 1 bila
 * ada yang gagal, sehingga bisa dipakai pemantauan dari cron.
 */
final class HealthCommand extends Command
{
    public const HEARTBEAT_KEY = 'hub.schedule.heartbeat';

    protected $signature = 'hub:health';

    protected $description = 'Memeriksa kesehatan Barito Hub: database, disk, backup, cron, antrean, dan rekap';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    private bool $healthy = true;

    public function handle(Container $app, RollupLedger $ledger): int
    {
        $this->check('database', function (): string {
            DB::select('select 1');

            return (string) DB::connection()->getDriverName();
        });

        foreach (array_unique([(string) config('hub.files_disk', 'local'), 'backups']) as $disk) {
            $this->check('disk '.$disk, function () use ($disk): string {
                $probe = '.health-'.Str::random(8);
                Storage::disk($disk)->put($probe, 'ok');
                Storage::disk($disk)->delete($probe);

                return __('health.writable');
            });
        }

        $this->check('backup', function (): string {
            $newest = BackupDestination::create('backups', (string) config('backup.backup.name'))->newestBackup();
            // Waktu arsip dari sistem berkas (UTC); tampilkan dalam WITA.
            $at = $newest?->date()->timezone((string) config('app.timezone'))->format('Y-m-d H:i');

            if ($newest === null) {
                throw new \RuntimeException(__('health.no_backup'));
            }

            if ($newest->date()->lt(now()->subHours(26))) {
                throw new \RuntimeException(__('health.backup_old', ['date' => $at]));
            }

            if (blank(config('backup.backup.password'))) {
                throw new \RuntimeException(__('health.backup_unencrypted'));
            }

            return __('health.backup_ok', ['date' => $at, 'size' => round($newest->sizeInBytes() / 1048576, 1)]);
        });

        $this->check('cron', function (): string {
            $beat = Cache::get(self::HEARTBEAT_KEY);

            if (! is_string($beat) || CarbonImmutable::parse($beat)->lt(now()->subMinutes(5))) {
                throw new \RuntimeException(__('health.cron_stale', ['at' => is_string($beat) ? $beat : '-']));
            }

            return __('health.cron_ok', ['at' => $beat]);
        });

        $this->check('queue', function (): string {
            $stuck = DB::table('jobs')->where('created_at', '<', now()->subMinutes(10)->getTimestamp())->count();
            $failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();

            if ($stuck > 0 || $failed > 0) {
                throw new \RuntimeException(__('health.queue_problem', ['stuck' => $stuck, 'failed' => $failed]));
            }

            return __('health.queue_ok');
        });

        $this->check('rekap', function () use ($app, $ledger): string {
            $yesterday = CarbonImmutable::now()->startOfDay()->subDay();

            /** @var RetentionTarget $target */
            foreach ($app->tagged('retention.targets') as $target) {
                $rollup = $target->rollup();
                $last = $rollup !== null ? $ledger->lastDone($rollup) : null;

                if ($rollup !== null && ($last === null || $last->lt($yesterday->subDay()))) {
                    throw new \RuntimeException(__('health.rollup_stale', ['name' => $rollup->name(), 'date' => $last?->toDateString() ?? '-']));
                }
            }

            return __('health.rollup_ok');
        });

        $this->check('debug', function (): string {
            if (app()->isProduction() && config('app.debug')) {
                throw new \RuntimeException(__('health.debug_on'));
            }

            return config('app.debug') ? __('health.debug_local') : __('health.debug_off');
        });

        $this->table([__('health.check'), __('health.status'), __('health.detail')], $this->rows);

        return $this->healthy ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  callable(): string  $probe
     */
    private function check(string $name, callable $probe): void
    {
        try {
            $this->rows[] = [$name, 'OK', $probe()];
        } catch (Throwable $e) {
            $this->healthy = false;
            // Hanya pesan pemeriksaan; tidak menampilkan jejak atau path rahasia.
            $this->rows[] = [$name, __('health.failed'), $e instanceof \RuntimeException ? $e->getMessage() : class_basename($e)];
        }
    }
}
