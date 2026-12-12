<?php

namespace App\Modules\Bmn\Filament\Widgets;

use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Bmn\Models\Loan;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Pinjaman yang lewat jatuh tempo (ADR 0006: Loan::overdue). Diperbarui
 * tiap 60 detik lewat polling Livewire, karena hosting tanpa WebSocket.
 */
class OverdueLoansWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Gate::allows('viewAll', Loan::class);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('bmn.dashboard.overdue_table'))
            ->query(fn (): Builder => Loan::query()->overdue()->with(['item', 'borrower']))
            ->poll('60s')
            ->defaultSort('due_at')
            ->paginated([10, 25])
            ->columns([
                TextColumn::make('item.inventory_code')->label(__('bmn.items.inventory_code'))->fontFamily('mono')
                    ->url(fn (Loan $record): string => ItemResource::getUrl('view', ['record' => $record->item_id])),
                TextColumn::make('item.name')->label(__('bmn.loans.item')),
                TextColumn::make('borrower.name')->label(__('bmn.loans.borrower')),
                TextColumn::make('due_at')->label(__('bmn.loans.due_at'))->dateTime('d-m-Y H:i')->color('danger'),
                TextColumn::make('late')->label(__('bmn.dashboard.days_late'))
                    ->state(fn (Loan $record): string => __('bmn.dashboard.days', ['count' => max(1, (int) $record->due_at->diffInDays(now()))])),
            ])
            ->emptyStateHeading(__('bmn.dashboard.overdue_empty'));
    }
}
