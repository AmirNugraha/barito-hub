<?php

namespace App\Modules\Hub\Filament\Widgets;

use App\Modules\Hub\Stats\ClickStatistics;
use App\Modules\Hub\Stats\StatisticsFilter;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class ClickSummaryWidget extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return Gate::allows('viewStatistics');
    }

    protected function getStats(): array
    {
        $summary = app(ClickStatistics::class)->summary(StatisticsFilter::fromArray($this->pageFilters));

        return [
            Stat::make(__('stats.summary.total'), number_format($summary['total'], 0, ',', '.')),
            Stat::make(__('stats.summary.allowed'), number_format($summary['allowed'], 0, ',', '.'))->color('success'),
            Stat::make(__('stats.summary.denied'), number_format($summary['denied'], 0, ',', '.'))->color('danger'),
            Stat::make(__('stats.summary.login_failed'), number_format($summary['login_failed'], 0, ',', '.'))->color('warning'),
        ];
    }
}
