<?php

namespace App\Shared\Retention;

use App\Shared\Contracts\DailyRollup;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Buku catatan daily_rollups: hari mana yang sudah selesai direkap.
 */
final class RollupLedger
{
    public function isDone(DailyRollup $rollup, CarbonImmutable $date): bool
    {
        return DB::table('daily_rollups')
            ->where('name', $rollup->name())
            ->where('date', $date->toDateString())
            ->exists();
    }

    public function lastDone(DailyRollup $rollup): ?CarbonImmutable
    {
        $date = DB::table('daily_rollups')->where('name', $rollup->name())->max('date');

        return is_string($date) ? CarbonImmutable::parse($date)->startOfDay() : null;
    }

    public function markDone(DailyRollup $rollup, CarbonImmutable $date, int $rows): void
    {
        DB::table('daily_rollups')->upsert(
            [['name' => $rollup->name(), 'date' => $date->toDateString(), 'rows' => $rows, 'completed_at' => now()]],
            ['name', 'date'],
            ['rows', 'completed_at'],
        );
    }
}
