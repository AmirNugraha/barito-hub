<?php

namespace App\Modules\Bmn\Reports;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Loan;
use App\Modules\Bmn\Models\Repair;
use App\Shared\Contracts\UnitReportSource;
use App\Shared\Data\ReportPeriod;
use App\Shared\Support\UnitDirectory;
use App\Shared\Support\UnitScope;

/**
 * BMN per seksi penanggung jawab. Jumlah barang (aktif, dipinjam, rusak,
 * diperbaiki, terlambat kembali) adalah posisi saat data diambil; perbaikan
 * selesai dan biayanya menurut periode (tanggal selesai). Lihat ADR 0007.
 */
final class ItemSource implements UnitReportSource
{
    private const COLUMNS = ['active', 'borrowed', 'overdue', 'minor', 'major', 'repairing', 'finished', 'cost'];

    public function __construct(
        private readonly UnitDirectory $units,
    ) {}

    public function key(): string
    {
        return 'bmn';
    }

    public function title(): string
    {
        return __('reports.sources.bmn.title');
    }

    public function headings(): array
    {
        return [
            __('reports.columns.unit'),
            __('reports.columns.items_active'),
            __('reports.columns.items_borrowed'),
            __('reports.columns.loans_overdue'),
            __('reports.columns.items_minor_damage'),
            __('reports.columns.items_major_damage'),
            __('reports.columns.items_under_repair'),
            __('reports.columns.repairs_finished'),
            __('reports.columns.repair_cost'),
        ];
    }

    public function rows(ReportPeriod $period, UnitScope $scope): array
    {
        /** @var array<int, array<string, int|float>> $byUnit */
        $byUnit = [];

        $items = Item::query()
            ->selectRaw(
                'unit_id, '
                .'sum(case when status <> ? then 1 else 0 end) as active, '
                .'sum(case when status = ? then 1 else 0 end) as borrowed, '
                .'sum(case when status = ? then 1 else 0 end) as repairing, '
                .'sum(case when `condition` = ? then 1 else 0 end) as minor, '
                .'sum(case when `condition` = ? then 1 else 0 end) as major',
                [ItemStatus::Inactive->value, ItemStatus::Borrowed->value, ItemStatus::UnderRepair->value, ItemCondition::MinorDamage->value, ItemCondition::MajorDamage->value],
            )
            ->groupBy('unit_id');

        foreach ($scope->apply($items, 'unit_id')->toBase()->get() as $row) {
            foreach (['active', 'borrowed', 'repairing', 'minor', 'major'] as $column) {
                $byUnit[(int) $row->unit_id][$column] = (int) $row->{$column};
            }
        }

        $overdue = Loan::query()
            ->overdue()
            ->join('bmn_items', 'bmn_items.id', '=', 'bmn_loans.item_id')
            ->whereNull('bmn_items.deleted_at')
            ->selectRaw('bmn_items.unit_id as unit_id, count(*) as total')
            ->groupBy('bmn_items.unit_id');

        foreach ($scope->apply($overdue, 'bmn_items.unit_id')->toBase()->get() as $row) {
            $byUnit[(int) $row->unit_id]['overdue'] = (int) $row->total;
        }

        foreach ($this->repairs($period, $scope) as $unitId => $repair) {
            $byUnit[$unitId]['finished'] = $repair['finished'];
            $byUnit[$unitId]['cost'] = $repair['cost'];
        }

        $rows = [];

        foreach ($this->units->only(array_keys($byUnit)) as $unitId => $name) {
            $values = array_map(fn (string $column): int|float => $byUnit[$unitId][$column] ?? 0, self::COLUMNS);
            $rows[] = [$name, ...$values];
        }

        return $rows;
    }

    public function trendLabel(): string
    {
        return __('reports.sources.bmn.trend');
    }

    public function monthlyTotals(ReportPeriod $until, int $months, UnitScope $scope): array
    {
        $totals = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $period = $until->subMonths($i);
            $totals[$period->key()] = array_sum(array_column($this->repairs($period, $scope), 'cost'));
        }

        return $totals;
    }

    /**
     * Perbaikan yang ditutup pada periode: jumlah yang selesai dan total biaya
     * (termasuk biaya pemeriksaan perbaikan yang tidak berhasil).
     *
     * @return array<int, array{finished: int, cost: float}>
     */
    private function repairs(ReportPeriod $period, UnitScope $scope): array
    {
        $query = Repair::query()
            ->join('bmn_items', 'bmn_items.id', '=', 'bmn_repairs.item_id')
            ->whereBetween('bmn_repairs.finished_at', [$period->start(), $period->end()])
            ->selectRaw(
                'bmn_items.unit_id as unit_id, '
                .'sum(case when bmn_repairs.status = ? then 1 else 0 end) as finished, '
                .'coalesce(sum(bmn_repairs.cost), 0) as cost',
                [RepairStatus::Finished->value],
            )
            ->groupBy('bmn_items.unit_id');

        $result = [];

        foreach ($scope->apply($query, 'bmn_items.unit_id')->toBase()->get() as $row) {
            $result[(int) $row->unit_id] = ['finished' => (int) $row->finished, 'cost' => round((float) $row->cost, 2)];
        }

        return $result;
    }
}
