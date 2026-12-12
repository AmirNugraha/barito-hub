<?php

namespace App\Modules\Hub\Console;

use App\Modules\Hub\Actions\Health\CheckApplicationHealth;
use Illuminate\Console\Command;

/**
 * hub:check-applications: cek status aplikasi yang ditandai (F12). Dijadwalkan
 * tiap 5 menit dari satu cron schedule:run.
 */
final class CheckApplicationsCommand extends Command
{
    protected $signature = 'hub:check-applications';

    protected $description = 'Cek status aplikasi yang ditandai "Cek status" dan simpan hasilnya 30 hari';

    public function handle(CheckApplicationHealth $check): int
    {
        $result = $check();

        $this->info(__('hub.health.summary', $result));

        return self::SUCCESS;
    }
}
