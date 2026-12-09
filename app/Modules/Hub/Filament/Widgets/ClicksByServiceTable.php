<?php

namespace App\Modules\Hub\Filament\Widgets;

use App\Modules\Hub\Stats\ClickStatistics;
use App\Modules\Hub\Stats\StatisticsFilter;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class ClicksByServiceTable extends Widget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected string $view = 'hub::filament.widgets.clicks-table';

    public static function canView(): bool
    {
        return Gate::allows('viewStatistics');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'heading' => __('stats.by_service'),
            'labelHeading' => __('stats.columns.service'),
            'rows' => app(ClickStatistics::class)->byService(StatisticsFilter::fromArray($this->pageFilters)),
        ];
    }
}
