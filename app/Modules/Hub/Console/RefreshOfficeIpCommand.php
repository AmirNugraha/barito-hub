<?php

namespace App\Modules\Hub\Console;

use App\Modules\Hub\Actions\Settings\RefreshOfficeIp;
use Illuminate\Console\Command;

/**
 * Dijalankan scheduler tiap 5 menit (cron schedule:run di cPanel).
 */
final class RefreshOfficeIpCommand extends Command
{
    protected $signature = 'hub:refresh-office-ip';

    protected $description = 'Membaca IP kantor dari nama host DDNS di Pengaturan';

    public function handle(RefreshOfficeIp $refresh): int
    {
        $ip = $refresh();

        $this->line($ip === null ? 'DDNS belum diatur atau belum terbaca.' : 'IP kantor berlaku: '.$ip);

        return self::SUCCESS;
    }
}
