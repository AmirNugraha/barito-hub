<?php

namespace App\Modules\Hub\Retention;

use App\Shared\Contracts\DailyRollup;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Rekap click_logs per hari, layanan, aplikasi, seksi, sumber, dan hasil.
 * Seksi diambil dari unit pengguna saat direkap; klik tamu tanpa seksi.
 */
final class ClickDailyRollup implements DailyRollup
{
    public function name(): string
    {
        return 'click_logs';
    }

    public function rollup(CarbonImmutable $date): int
    {
        $start = $date->startOfDay();

        DB::table('click_stats_daily')->where('date', $start->toDateString())->delete();

        return DB::table('click_stats_daily')->insertUsing(
            ['date', 'service_id', 'application_id', 'unit_id', 'source', 'result', 'total'],
            DB::table('click_logs')
                ->leftJoin('users', 'users.id', '=', 'click_logs.user_id')
                ->selectRaw(
                    '? as date, click_logs.service_id, click_logs.application_id, users.unit_id, click_logs.source, click_logs.result, count(*) as total',
                    [$start->toDateString()],
                )
                ->where('click_logs.clicked_at', '>=', $start)
                ->where('click_logs.clicked_at', '<', $start->addDay())
                ->groupBy('click_logs.service_id', 'click_logs.application_id', 'users.unit_id', 'click_logs.source', 'click_logs.result'),
        );
    }
}
