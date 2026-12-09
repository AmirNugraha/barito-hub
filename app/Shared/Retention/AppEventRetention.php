<?php

namespace App\Shared\Retention;

use App\Shared\Contracts\DailyRollup;
use App\Shared\Contracts\RetentionTarget;

/**
 * Masa simpan app_events. Lama simpannya diisi modul Hub dari Pengaturan >
 * Data. Model AppEvent tetap menolak penghapusan; hanya PruneExpiredRecords
 * yang menghapus, dan hanya hari yang sudah direkap (ADR 0004).
 */
final class AppEventRetention implements RetentionTarget
{
    public function __construct(private readonly int $months) {}

    public function table(): string
    {
        return 'app_events';
    }

    public function timestampColumn(): string
    {
        return 'occurred_at';
    }

    public function retentionMonths(): int
    {
        return $this->months;
    }

    public function rollup(): DailyRollup
    {
        return new EventDailyRollup;
    }
}
