<?php

namespace App\Modules\Hub\Reports;

use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Models\ClickLog;
use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\UnitReportSource;
use App\Shared\Data\ReportPeriod;
use App\Shared\Support\UnitDirectory;
use App\Shared\Support\UnitScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Pemakaian layanan per seksi: klik diizinkan dan ditolak per layanan. Hari
 * yang sudah lewat diambil dari rekap harian (click_stats_daily), hari ini
 * dari log mentah agar dashboard bulan berjalan tetap terbaru.
 */
final class ServiceUsageSource implements UnitReportSource
{
    private const NO_UNIT = 0;

    public function __construct(
        private readonly UnitDirectory $units,
    ) {}

    public function key(): string
    {
        return 'layanan';
    }

    public function title(): string
    {
        return __('reports.sources.layanan.title');
    }

    public function headings(): array
    {
        return [
            __('reports.columns.unit'),
            __('reports.columns.service'),
            __('reports.columns.allowed'),
            __('reports.columns.denied'),
            __('reports.columns.total'),
        ];
    }

    public function rows(ReportPeriod $period, UnitScope $scope): array
    {
        $counts = [];

        foreach ($this->grouped($period, $scope) as $row) {
            $key = $row['unit_id'].'|'.$row['service_id'];
            $counts[$key] ??= ['unit_id' => $row['unit_id'], 'service_id' => $row['service_id'], 'allowed' => 0, 'denied' => 0];
            $counts[$key][$row['result'] === AccessResult::Allowed->value ? 'allowed' : 'denied'] += $row['total'];
        }

        $unitOrder = array_flip(array_keys($this->units->names()));
        $unitNames = $this->units->names();
        $serviceNames = Service::query()->pluck('name', 'id')->all();

        usort($counts, fn (array $a, array $b): int => [$unitOrder[$a['unit_id']] ?? PHP_INT_MAX, $b['allowed'] + $b['denied']]
            <=> [$unitOrder[$b['unit_id']] ?? PHP_INT_MAX, $a['allowed'] + $a['denied']]);

        return array_map(fn (array $row): array => [
            $row['unit_id'] === self::NO_UNIT ? __('reports.no_unit') : ($unitNames[$row['unit_id']] ?? '#'.$row['unit_id']),
            (string) ($serviceNames[$row['service_id']] ?? '#'.$row['service_id']),
            $row['allowed'],
            $row['denied'],
            $row['allowed'] + $row['denied'],
        ], $counts);
    }

    public function trendLabel(): string
    {
        return __('reports.sources.layanan.trend');
    }

    public function monthlyTotals(ReportPeriod $until, int $months, UnitScope $scope): array
    {
        $totals = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $period = $until->subMonths($i);
            $totals[$period->key()] = array_sum(array_column($this->grouped($period, $scope), 'total'));
        }

        return $totals;
    }

    /**
     * @return list<array{unit_id: int, service_id: int, result: string, total: int}>
     */
    private function grouped(ReportPeriod $period, UnitScope $scope): array
    {
        $today = CarbonImmutable::today(config('app.timezone'));
        $rows = [];

        $daily = DB::table('click_stats_daily')
            ->whereBetween('date', [$period->start()->toDateString(), $period->end()->toDateString()])
            ->where('date', '<', $today->toDateString())
            ->selectRaw('unit_id, service_id, result, sum(total) as total')
            ->groupBy('unit_id', 'service_id', 'result');

        foreach ($scope->apply($daily, 'unit_id')->get() as $row) {
            $rows[] = $this->normalize($row->unit_id, $row->service_id, $row->result, $row->total);
        }

        if ($period->contains($today)) {
            $live = ClickLog::query()
                ->leftJoin('users', 'users.id', '=', 'click_logs.user_id')
                ->where('click_logs.clicked_at', '>=', $today)
                ->selectRaw('users.unit_id as unit_id, click_logs.service_id as service_id, click_logs.result as result, count(*) as total')
                ->groupBy('users.unit_id', 'click_logs.service_id', 'click_logs.result');

            foreach ($scope->apply($live, 'users.unit_id')->toBase()->get() as $row) {
                $rows[] = $this->normalize($row->unit_id, $row->service_id, $row->result, $row->total);
            }
        }

        return $rows;
    }

    /**
     * @return array{unit_id: int, service_id: int, result: string, total: int}
     */
    private function normalize(mixed $unitId, mixed $serviceId, mixed $result, mixed $total): array
    {
        return [
            'unit_id' => $unitId === null ? self::NO_UNIT : (int) $unitId,
            'service_id' => (int) $serviceId,
            'result' => (string) $result,
            'total' => (int) $total,
        ];
    }
}
