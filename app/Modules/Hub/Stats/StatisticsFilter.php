<?php

namespace App\Modules\Hub\Stats;

use Illuminate\Support\Carbon;

/**
 * Saringan statistik dashboard: unit kerja (seksi) dan periode hari terakhir.
 */
final readonly class StatisticsFilter
{
    public const PERIODS = [7, 30, 90];

    public function __construct(
        public ?int $unitId = null,
        public int $days = 30,
    ) {}

    /**
     * @param  array<string, mixed>|null  $filters  state filter dashboard
     */
    public static function fromArray(?array $filters): self
    {
        $days = (int) ($filters['days'] ?? 30);

        return new self(
            unitId: filled($filters['unit_id'] ?? null) ? (int) $filters['unit_id'] : null,
            days: in_array($days, self::PERIODS, true) ? $days : 30,
        );
    }

    public function since(): Carbon
    {
        return now()->subDays($this->days)->startOfDay();
    }
}
