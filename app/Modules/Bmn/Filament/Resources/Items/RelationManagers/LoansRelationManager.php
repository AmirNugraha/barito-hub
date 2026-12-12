<?php

namespace App\Modules\Bmn\Filament\Resources\Items\RelationManagers;

use App\Modules\Bmn\Models\Loan;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Riwayat peminjaman sebuah barang: nama peminjam dan keperluan hanya untuk
 * Operator BMN (BmnPolicy::viewCustody).
 */
class LoansRelationManager extends RelationManager
{
    protected static string $relationship = 'loans';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewCustody', $ownerRecord);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('bmn.loans.history');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['borrower', 'handler']))
            ->defaultSort('borrowed_at', 'desc')
            ->columns([
                TextColumn::make('borrower.name')->label(__('bmn.loans.borrower')),
                TextColumn::make('purpose')->label(__('bmn.loans.purpose'))->limit(50),
                TextColumn::make('borrowed_at')->label(__('bmn.loans.borrowed_at'))->dateTime('d-m-Y H:i'),
                TextColumn::make('due_at')->label(__('bmn.loans.due_at'))->dateTime('d-m-Y H:i')
                    ->color(fn (Loan $record): ?string => $record->isOpen() && $record->due_at->isPast() ? 'danger' : null),
                TextColumn::make('returned_at')->label(__('bmn.loans.returned_at'))->dateTime('d-m-Y H:i')->placeholder(__('bmn.loans.open')),
                TextColumn::make('condition_in')->label(__('bmn.loans.condition_in'))
                    ->formatStateUsing(fn ($state): string => $state?->label() ?? '-'),
            ])
            ->emptyStateHeading(__('bmn.loans.empty'));
    }
}
