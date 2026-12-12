<?php

namespace App\Modules\Hub\Console;

use App\Modules\Hub\Actions\Reports\GenerateMonthlyReports;
use App\Shared\Data\ReportPeriod;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Menyiapkan laporan bulanan per seksi. Dijadwalkan tiap tanggal 1 pukul
 * 07.00 WITA untuk bulan sebelumnya; aman dijalankan ulang.
 */
final class MonthlyReportCommand extends Command
{
    protected $signature = 'hub:monthly-report
        {--period= : Bulan laporan (YYYY-MM); bawaan bulan lalu}
        {--force : Buat ulang walau laporan bulan itu sudah ada}';

    protected $description = 'Membuat laporan bulanan XLSX per seksi (rekap balai dan per unit)';

    public function handle(GenerateMonthlyReports $generate): int
    {
        try {
            $option = $this->option('period');
            $period = is_string($option) && $option !== '' ? ReportPeriod::fromString($option) : ReportPeriod::previous();
            $reports = $generate($period, null, (bool) $this->option('force'), 'command');
        } catch (InvalidArgumentException) {
            $this->error(__('reports.errors.period_format'));

            return self::INVALID;
        } catch (ValidationException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($reports === []) {
            $this->info(__('reports.console.skipped', ['period' => $period->key()]));

            return self::SUCCESS;
        }

        $this->info(__('reports.console.generated', ['period' => $period->key(), 'count' => count($reports)]));

        return self::SUCCESS;
    }
}
