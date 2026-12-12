<?php

namespace App\Modules\Persuratan\Reports;

use App\Modules\Persuratan\Enums\LetterStatus;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Contracts\UnitReportSource;
use App\Shared\Data\ReportPeriod;
use App\Shared\Support\UnitScope;

/**
 * Nomor surat per seksi dan jenis naskah menurut tanggal surat: terpakai dan
 * batal dipisah. Perihal dan tujuan surat tidak ikut dilaporkan.
 */
final class LetterNumberSource implements UnitReportSource
{
    public function key(): string
    {
        return 'surat';
    }

    public function title(): string
    {
        return __('reports.sources.surat.title');
    }

    public function headings(): array
    {
        return [
            __('reports.columns.unit'),
            __('reports.columns.document_type'),
            __('reports.columns.used'),
            __('reports.columns.cancelled'),
        ];
    }

    public function rows(ReportPeriod $period, UnitScope $scope): array
    {
        $query = OutgoingLetter::query()
            ->join('units', 'units.id', '=', 'surat_outgoing.unit_id')
            ->join('surat_document_types', 'surat_document_types.id', '=', 'surat_outgoing.document_type_id')
            ->whereBetween('surat_outgoing.letter_date', [$period->start()->toDateString(), $period->end()->toDateString()])
            ->selectRaw(
                'units.name as unit_name, surat_document_types.code as type_code, surat_document_types.name as type_name, '
                .'sum(case when surat_outgoing.status = ? then 1 else 0 end) as used, '
                .'sum(case when surat_outgoing.status = ? then 1 else 0 end) as cancelled',
                [LetterStatus::Used->value, LetterStatus::Cancelled->value],
            )
            ->groupBy('units.id', 'units.name', 'units.sort_order', 'surat_document_types.id', 'surat_document_types.code', 'surat_document_types.name', 'surat_document_types.sort_order')
            ->orderBy('units.sort_order')
            ->orderBy('units.name')
            ->orderBy('surat_document_types.sort_order')
            ->orderBy('surat_document_types.code');

        $rows = [];

        foreach ($scope->apply($query, 'surat_outgoing.unit_id')->toBase()->get() as $row) {
            $rows[] = [
                (string) $row->unit_name,
                $row->type_code.' - '.$row->type_name,
                (int) $row->used,
                (int) $row->cancelled,
            ];
        }

        return $rows;
    }

    public function trendLabel(): string
    {
        return __('reports.sources.surat.trend');
    }

    public function monthlyTotals(ReportPeriod $until, int $months, UnitScope $scope): array
    {
        $totals = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $period = $until->subMonths($i);
            $query = OutgoingLetter::query()
                ->where('status', LetterStatus::Used)
                ->whereBetween('letter_date', [$period->start()->toDateString(), $period->end()->toDateString()]);

            $totals[$period->key()] = $scope->apply($query, 'unit_id')->count();
        }

        return $totals;
    }
}
