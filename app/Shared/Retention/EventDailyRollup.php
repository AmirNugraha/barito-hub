<?php

namespace App\Shared\Retention;

use App\Shared\Contracts\DailyRollup;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Rekap app_events per hari, jenis kejadian, modul, dan hasil, beserta
 * jumlah pelaku unik.
 */
final class EventDailyRollup implements DailyRollup
{
    public function name(): string
    {
        return 'app_events';
    }

    public function rollup(CarbonImmutable $date): int
    {
        $start = $date->startOfDay();

        DB::table('event_stats_daily')->where('date', $start->toDateString())->delete();

        return DB::table('event_stats_daily')->insertUsing(
            ['date', 'event_type', 'module', 'outcome', 'total', 'unique_actors'],
            DB::table('app_events')
                ->selectRaw('? as date, event_type, module, outcome, count(*) as total, count(distinct actor_id) as unique_actors', [$start->toDateString()])
                ->where('occurred_at', '>=', $start)
                ->where('occurred_at', '<', $start->addDay())
                ->groupBy('event_type', 'module', 'outcome'),
        );
    }
}
