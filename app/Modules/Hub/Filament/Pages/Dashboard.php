<?php

namespace App\Modules\Hub\Filament\Pages;

use App\Modules\Hub\Filament\Widgets\ClicksByResultChart;
use App\Modules\Hub\Filament\Widgets\ClicksByServiceTable;
use App\Modules\Hub\Filament\Widgets\ClicksBySourceChart;
use App\Modules\Hub\Filament\Widgets\ClicksByUnitTable;
use App\Modules\Hub\Filament\Widgets\ClickSummaryWidget;
use App\Modules\Hub\Stats\StatisticsFilter;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\Facades\Gate;

/**
 * Dashboard /admin dengan statistik dasar klik per layanan, sumber, hasil, dan
 * seksi; bisa disaring per seksi dan periode (AC17). Statistik khusus
 * administrator. Pengguna yang hanya pimpinan diarahkan ke Dashboard pimpinan
 * (halaman ini adalah beranda panel /admin, jadi tidak bisa ditutup dengan 403).
 */
class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    public function mount(): void
    {
        if (self::isLeaderOnly()) {
            $this->redirect(LeaderDashboard::getUrl());
        }
    }

    public static function shouldRegisterNavigation(): bool
    {
        return ! self::isLeaderOnly();
    }

    private static function isLeaderOnly(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isLeader() && ! $user->isAdministrator() && ! $user->isServiceOperator();
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->visible(fn (): bool => Gate::allows('viewStatistics'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('unit_id')
                        ->label(__('stats.filters.unit'))
                        ->placeholder(__('stats.filters.all_units'))
                        ->options(fn (): array => Unit::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                    Select::make('days')
                        ->label(__('stats.filters.period'))
                        ->options(array_combine(
                            StatisticsFilter::PERIODS,
                            array_map(fn (int $days): string => __('stats.filters.days', ['days' => $days]), StatisticsFilter::PERIODS),
                        ))
                        ->default(30)
                        ->selectablePlaceholder(false),
                ]),
        ]);
    }

    public function getWidgets(): array
    {
        return [
            AccountWidget::class,
            ClickSummaryWidget::class,
            ClicksBySourceChart::class,
            ClicksByResultChart::class,
            ClicksByServiceTable::class,
            ClicksByUnitTable::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
