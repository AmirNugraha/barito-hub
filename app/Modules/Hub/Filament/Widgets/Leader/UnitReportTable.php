<?php

namespace App\Modules\Hub\Filament\Widgets\Leader;

use App\Modules\Hub\Filament\Pages\LeaderDashboard;
use App\Modules\Hub\Reports\ReportSources;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Tabel per seksi dari satu sumber laporan. Hanya-baca; diperbarui lewat
 * polling 60 detik (hosting tanpa WebSocket).
 */
class UnitReportTable extends Widget
{
    use InteractsWithPageFilters;

    #[Locked]
    public string $source = '';

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'hub::filament.widgets.unit-report-table';

    public static function canView(): bool
    {
        return Gate::allows('viewLeaderDashboard');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $source = app(ReportSources::class)->find($this->source);
        $filters = $this->pageFilters ?? [];
        $scope = LeaderDashboard::scopeOf($filters['unit_id'] ?? null);

        return [
            'heading' => $source?->title() ?? '',
            'description' => LeaderDashboard::periodOf($filters['period'] ?? null)->label(),
            'headings' => $source?->headings() ?? [],
            'rows' => $source === null || $scope->isEmpty() ? [] : $source->rows(LeaderDashboard::periodOf($filters['period'] ?? null), $scope),
        ];
    }
}
