<?php

namespace App\Modules\Hub\Filament\Widgets;

use App\Modules\Hub\Stats\ClickStatistics;
use App\Modules\Hub\Stats\StatisticsFilter;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Facades\Gate;

class ClicksBySourceChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return Gate::allows('viewStatistics');
    }

    public function getHeading(): string
    {
        return __('stats.by_source');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $counts = app(ClickStatistics::class)->bySource(StatisticsFilter::fromArray($this->pageFilters));

        return [
            'datasets' => [['label' => __('stats.clicks'), 'data' => array_values($counts)]],
            'labels' => array_keys($counts),
        ];
    }
}
