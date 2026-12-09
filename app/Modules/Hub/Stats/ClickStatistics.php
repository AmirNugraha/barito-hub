<?php

namespace App\Modules\Hub\Stats;

use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Enums\ClickSource;
use App\Modules\Hub\Models\ClickLog;
use App\Modules\Hub\Models\LoginLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kueri agregat statistik klik untuk dashboard /admin (AC17). Seksi diambil
 * dari unit kerja pengguna yang mengklik; klik tamu tidak punya seksi.
 */
final class ClickStatistics
{
    /**
     * @return array{total: int, allowed: int, denied: int, login_failed: int}
     */
    public function summary(StatisticsFilter $filter): array
    {
        $total = $this->clicks($filter)->count();
        $allowed = $this->clicks($filter)->where('click_logs.result', AccessResult::Allowed->value)->count();

        $failedLogins = LoginLog::query()
            ->where('success', false)
            ->where('created_at', '>=', $filter->since())
            ->when($filter->unitId !== null, fn (Builder $q) => $q->whereIn(
                'user_id',
                fn ($users) => $users->select('id')->from('users')->where('unit_id', $filter->unitId),
            ))
            ->count();

        return ['total' => $total, 'allowed' => $allowed, 'denied' => $total - $allowed, 'login_failed' => $failedLogins];
    }

    /**
     * @return list<array{label: string, total: int, allowed: int, denied: int}>
     */
    public function byService(StatisticsFilter $filter): array
    {
        return $this->grouped(
            $this->clicks($filter)->leftJoin('services', 'services.id', '=', 'click_logs.service_id'),
            'services.name',
            __('stats.unknown_service'),
        );
    }

    /**
     * @return list<array{label: string, total: int, allowed: int, denied: int}>
     */
    public function byUnit(StatisticsFilter $filter): array
    {
        return $this->grouped(
            $this->clicks($filter)->leftJoin('units', 'units.id', '=', 'users.unit_id'),
            'units.name',
            __('stats.no_unit'),
        );
    }

    /**
     * @return array<string, int> label sumber => jumlah
     */
    public function bySource(StatisticsFilter $filter): array
    {
        $counts = $this->countBy($filter, 'click_logs.source');
        $result = [];

        foreach (ClickSource::cases() as $source) {
            $result[__('stats.sources.'.$source->value)] = $counts[$source->value] ?? 0;
        }

        return $result;
    }

    /**
     * @return array<string, int> label hasil => jumlah
     */
    public function byResult(StatisticsFilter $filter): array
    {
        $counts = $this->countBy($filter, 'click_logs.result');
        $result = [];

        foreach (AccessResult::cases() as $access) {
            $result[$access->getLabel()] = $counts[$access->value] ?? 0;
        }

        return $result;
    }

    /**
     * @return Builder<ClickLog>
     */
    private function clicks(StatisticsFilter $filter): Builder
    {
        return ClickLog::query()
            ->leftJoin('users', 'users.id', '=', 'click_logs.user_id')
            ->where('click_logs.clicked_at', '>=', $filter->since())
            ->when($filter->unitId !== null, fn (Builder $q) => $q->where('users.unit_id', $filter->unitId));
    }

    /**
     * @return array<string, int>
     */
    private function countBy(StatisticsFilter $filter, string $column): array
    {
        $counts = [];

        foreach ($this->clicks($filter)->selectRaw("{$column} as grp, count(*) as total")->groupBy($column)->toBase()->get() as $row) {
            $counts[(string) $row->grp] = (int) $row->total;
        }

        return $counts;
    }

    /**
     * @param  Builder<ClickLog>  $query
     * @return list<array{label: string, total: int, allowed: int, denied: int}>
     */
    private function grouped(Builder $query, string $labelColumn, string $fallback): array
    {
        $rows = $query
            ->selectRaw("{$labelColumn} as label, count(*) as total, sum(case when click_logs.result = ? then 1 else 0 end) as allowed", [AccessResult::Allowed->value])
            ->groupBy($labelColumn)
            ->orderByDesc('total')
            ->limit(20)
            ->toBase()
            ->get();

        $result = [];

        foreach ($rows as $row) {
            $total = (int) $row->total;
            $allowed = (int) $row->allowed;
            $result[] = [
                'label' => $row->label !== null ? (string) $row->label : $fallback,
                'total' => $total,
                'allowed' => $allowed,
                'denied' => $total - $allowed,
            ];
        }

        return $result;
    }
}
