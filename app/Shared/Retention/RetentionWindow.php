<?php

namespace App\Shared\Retention;

use App\Shared\Contracts\RetentionTarget;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Batas waktu masa simpan. Batas selalu di awal hari (WITA), sehingga hari di
 * bawah batas sudah utuh terhapus dan hari di atasnya masih utuh.
 */
final class RetentionWindow
{
    public static function cutoff(RetentionTarget $target, ?CarbonImmutable $today = null): CarbonImmutable
    {
        $today ??= CarbonImmutable::now();

        return $today->startOfDay()->subMonthsNoOverflow($target->retentionMonths());
    }

    /** Hari tertua yang masih punya baris mentah. */
    public static function oldestDay(RetentionTarget $target): ?CarbonImmutable
    {
        $oldest = DB::table($target->table())->min($target->timestampColumn());

        return is_string($oldest) ? CarbonImmutable::parse($oldest)->startOfDay() : null;
    }
}
