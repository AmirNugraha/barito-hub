<?php

namespace App\Shared\Console;

use App\Shared\Actions\Retention\RunDailyRollup;
use App\Shared\Contracts\RetentionTarget;
use App\Shared\Retention\RetentionWindow;
use App\Shared\Retention\RollupLedger;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Container\Container;
use Throwable;

/**
 * Rekap harian log mentah ke tabel statistik permanen. Tanpa opsi, merekap
 * semua hari yang belum direkap sampai kemarin (hari yang terlewat ikut terisi).
 */
final class RollupDailyCommand extends Command
{
    protected $signature = 'hub:rollup-daily
        {--date= : Rekap ulang satu tanggal (Y-m-d)}
        {--from= : Rekap ulang dari tanggal ini (Y-m-d) sampai kemarin}';

    protected $description = 'Merekap log klik dan catatan kejadian per hari ke tabel statistik';

    public function handle(Container $app, RunDailyRollup $runRollup, RollupLedger $ledger): int
    {
        $yesterday = CarbonImmutable::now()->startOfDay()->subDay();

        try {
            $date = $this->dateOption('date');
            $from = $this->dateOption('from');
        } catch (Throwable) {
            $this->error(__('retention.invalid_date'));

            return self::FAILURE;
        }

        $rows = [];

        /** @var RetentionTarget $target */
        foreach ($app->tagged('retention.targets') as $target) {
            $rollup = $target->rollup();

            if ($rollup === null) {
                continue;
            }

            // Instalasi baru: mulai dari hari tertua yang punya log, paling lambat kemarin.
            $oldest = RetentionWindow::oldestDay($target);
            $start = $date ?? $from ?? $ledger->lastDone($rollup)?->addDay()
                ?? ($oldest !== null && $oldest->lessThan($yesterday) ? $oldest : $yesterday);
            $end = $date ?? $yesterday;

            for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
                $written = $runRollup($target, $day);
                $rows[] = [$rollup->name(), $day->toDateString(), $written ?? __('retention.skipped')];
            }
        }

        $this->table([__('retention.rollup'), __('retention.date'), __('retention.rows')], $rows);

        return self::SUCCESS;
    }

    private function dateOption(string $name): ?CarbonImmutable
    {
        $value = $this->option($name);

        if (! is_string($value) || $value === '') {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $value) ?: throw new \InvalidArgumentException($value);
    }
}
