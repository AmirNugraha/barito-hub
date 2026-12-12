<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Loan;
use App\Modules\Bmn\Models\Repair;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Files\XlsxWorkbook;
use App\Shared\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Laporan BMN XLSX untuk Operator BMN (AC10): barang per lokasi, per seksi,
 * barang dipinjam, barang rusak, dan biaya perbaikan per tahun. Dibuat
 * langsung tanpa antrean, seperti ekspor register (ADR 0008).
 */
final class ExportBmnReport
{
    public const REPORTS = ['by_location', 'by_unit', 'on_loan', 'damaged', 'repair_cost'];

    public function __construct(
        private readonly XlsxWorkbook $workbook,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @return array{name: string, contents: string, rows: int}
     */
    public function __invoke(User $operator, string $report, ?int $year = null): array
    {
        Gate::forUser($operator)->authorize('export', Item::class);

        [$keys, $rows] = match ($report) {
            'by_location' => $this->itemsBy('location'),
            'by_unit' => $this->itemsBy('unit'),
            'on_loan' => $this->onLoan(),
            'damaged' => $this->damaged(),
            'repair_cost' => $this->repairCost($year ?? (int) now()->year),
            default => throw new InvalidArgumentException("Laporan BMN tidak dikenal: {$report}"),
        };

        $title = __('bmn.reports.types.'.$report);
        $contents = $this->workbook->write([[
            'name' => $title,
            'headings' => array_map(fn (string $key): string => __('bmn.reports.columns.'.$key), $keys),
            'rows' => $rows,
        ]]);

        $metadata = ['report' => $report, 'rows' => count($rows)];

        if ($report === 'repair_cost') {
            $metadata['year'] = $year ?? (int) now()->year;
        }

        $this->events->record('bmn.report.exported', 'bmn', EventOutcome::Success, null, $operator, $metadata);

        return [
            'name' => __('bmn.reports.file_name', ['report' => $title, 'date' => now()->format('Y-m-d')]).'.xlsx',
            'contents' => $contents,
            'rows' => count($rows),
        ];
    }

    /**
     * Barang aktif (bukan tidak_aktif), dikelompokkan per lokasi atau seksi.
     *
     * @return array{0: list<string>, 1: list<list<string|int|float|null>>}
     */
    private function itemsBy(string $group): array
    {
        $items = Item::query()
            ->with(['category', 'location', 'unit'])
            ->where('status', '!=', ItemStatus::Inactive)
            ->get()
            ->sortBy(fn (Item $item): string => ($group === 'location' ? $item->location->label() : $item->unit->name).'|'.$item->inventory_code)
            ->values();

        $first = $group === 'location' ? 'location' : 'unit';
        $second = $group === 'location' ? 'unit' : 'location';
        $value = fn (Item $item, string $column): string => $column === 'location' ? $item->location->label() : $item->unit->name;

        $rows = $items->map(fn (Item $item): array => [
            $value($item, $first),
            (string) $item->inventory_code,
            (string) $item->asset_code,
            $item->nup,
            $item->name,
            $item->category->name,
            $value($item, $second),
            $item->condition->label(),
            $item->status->label(),
        ])->all();

        return [[$first, 'inventory_code', 'asset_code', 'nup', 'name', 'category', $second, 'condition', 'status'], $rows];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int|float|null>>}
     */
    private function onLoan(): array
    {
        $now = CarbonImmutable::now();

        $rows = Loan::query()
            ->open()
            ->with(['item.unit', 'item.location', 'borrower'])
            ->orderBy('due_at')
            ->get()
            ->map(fn (Loan $loan): array => [
                (string) $loan->item->inventory_code,
                $loan->item->name,
                $loan->item->unit->name,
                $loan->item->location->label(),
                $loan->borrower->name,
                $loan->borrowed_at->format('d-m-Y'),
                $loan->due_at->format('d-m-Y'),
                $loan->due_at->lt($now) ? __('bmn.reports.yes') : __('bmn.reports.no'),
            ])->all();

        return [['inventory_code', 'name', 'unit', 'location', 'borrower', 'borrowed_at', 'due_at', 'late'], $rows];
    }

    /**
     * @return array{0: list<string>, 1: list<list<string|int|float|null>>}
     */
    private function damaged(): array
    {
        $rows = Item::query()
            ->with(['category', 'location', 'unit'])
            ->whereIn('condition', [ItemCondition::MinorDamage, ItemCondition::MajorDamage])
            ->orderBy('condition')
            ->orderBy('inventory_code')
            ->get()
            ->map(fn (Item $item): array => [
                (string) $item->inventory_code,
                $item->name,
                $item->category->name,
                $item->condition->label(),
                $item->status->label(),
                $item->location->label(),
                $item->unit->name,
            ])->all();

        return [['inventory_code', 'name', 'category', 'condition', 'status', 'location', 'unit'], $rows];
    }

    /**
     * Perbaikan yang selesai (tahap akhir) pada tahun itu, ditambah baris jumlah.
     *
     * @return array{0: list<string>, 1: list<list<string|int|float|null>>}
     */
    private function repairCost(int $year): array
    {
        $start = CarbonImmutable::create($year)->startOfYear();

        $repairs = Repair::query()
            ->with(['item.unit'])
            ->whereIn('status', [RepairStatus::Finished, RepairStatus::Unrepairable])
            ->whereBetween('finished_at', [$start, $start->endOfYear()])
            ->orderBy('finished_at')
            ->get();

        $rows = $repairs->map(fn (Repair $repair): array => [
            (string) $repair->item->inventory_code,
            $repair->item->name,
            $repair->item->unit->name,
            $repair->reported_at->format('d-m-Y'),
            $repair->finished_at?->format('d-m-Y'),
            $repair->status->label(),
            (string) $repair->technician_or_vendor,
            $repair->cost !== null ? (float) $repair->cost : null,
        ])->all();

        if ($rows !== []) {
            $rows[] = [__('bmn.reports.total'), '', '', '', '', '', '', round((float) $repairs->sum(fn (Repair $repair): float => (float) $repair->cost), 2)];
        }

        return [['inventory_code', 'name', 'unit', 'reported_at', 'finished_at', 'repair_status', 'vendor', 'cost'], $rows];
    }
}
