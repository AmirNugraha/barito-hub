<?php

namespace App\Modules\Bmn\Filament\Pages;

use App\Modules\Bmn\Filament\Widgets\BmnStatsWidget;
use App\Modules\Bmn\Filament\Widgets\OverdueLoansWidget;
use App\Modules\Bmn\Models\Loan;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Ringkasan BMN untuk Operator BMN: jumlah barang per keadaan dan pinjaman
 * yang lewat jatuh tempo (diperbarui dengan polling, tanpa push).
 */
class BmnOverview extends BaseDashboard
{
    protected static string $routePath = 'ringkasan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 0;

    public static function canAccess(): bool
    {
        return Gate::allows('viewAll', Loan::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('bmn.dashboard.nav');
    }

    public function getTitle(): string
    {
        return __('bmn.dashboard.title');
    }

    public function getWidgets(): array
    {
        return [BmnStatsWidget::class, OverdueLoansWidget::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
