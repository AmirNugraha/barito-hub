<?php

namespace App\Modules\Bmn\Filament\Widgets;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Loan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Gate;

class BmnStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return Gate::allows('viewAll', Loan::class);
    }

    protected function getStats(): array
    {
        $active = Item::query()->where('status', '!=', ItemStatus::Inactive);
        $count = fn (int $value): string => number_format($value, 0, ',', '.');

        return [
            Stat::make(__('bmn.dashboard.active'), $count((clone $active)->count())),
            Stat::make(__('bmn.dashboard.borrowed'), $count(Item::query()->where('status', ItemStatus::Borrowed)->count()))->color('info'),
            Stat::make(__('bmn.dashboard.overdue'), $count(Loan::query()->overdue()->count()))->color('danger'),
            Stat::make(__('bmn.dashboard.repair'), $count(Item::query()->where('status', ItemStatus::UnderRepair)->count()))->color('warning'),
            Stat::make(__('bmn.dashboard.damaged'), $count((clone $active)->whereIn('condition', [ItemCondition::MinorDamage, ItemCondition::MajorDamage])->count()))->color('warning'),
        ];
    }
}
