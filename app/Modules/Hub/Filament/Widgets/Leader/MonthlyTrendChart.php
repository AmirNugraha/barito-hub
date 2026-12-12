<?php

namespace App\Modules\Hub\Filament\Widgets\Leader;

use App\Modules\Hub\Filament\Pages\LeaderDashboard;
use App\Modules\Hub\Reports\ReportSources;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Tren 12 bulan sampai bulan yang dipilih untuk satu sumber laporan.
 */
class MonthlyTrendChart extends ChartWidget
{
    use InteractsWithPageFilters;

    #[Locked]
    public string $source = '';

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '60s';

    protected ?string $maxHeight = '220px';

    public static function canView(): bool
    {
        return Gate::allows('viewLeaderDashboard');
    }

    public function getHeading(): string
    {
        return app(ReportSources::class)->find($this->source)?->trendLabel() ?? '';
    }

    public function getDescription(): string
    {
        return __('reports.dashboard.trend');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $source = app(ReportSources::class)->find($this->source);
        $filters = $this->pageFilters ?? [];
        $scope = LeaderDashboard::scopeOf($filters['unit_id'] ?? null);

        $totals = $source === null || $scope->isEmpty()
            ? []
            : $source->monthlyTotals(LeaderDashboard::periodOf($filters['period'] ?? null), LeaderDashboard::TREND_MONTHS, $scope);

        return [
            'datasets' => [['label' => $source?->trendLabel() ?? '', 'data' => array_values($totals)]],
            'labels' => array_keys($totals),
        ];
    }
}
