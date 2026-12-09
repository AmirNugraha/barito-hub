<?php

namespace App\Modules\Hub\Filament\Widgets;

use App\Modules\Hub\Stats\ClickStatistics;
use App\Modules\Hub\Stats\StatisticsFilter;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class ClicksByUnitTable extends Widget
{
    use InteractsWithPageFilters;

    protected static ?int $sort = 5;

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
            'heading' => __('stats.by_unit'),
            'labelHeading' => __('stats.columns.unit'),
            'rows' => app(ClickStatistics::class)->byUnit(StatisticsFilter::fromArray($this->pageFilters)),
        ];
    }
}
