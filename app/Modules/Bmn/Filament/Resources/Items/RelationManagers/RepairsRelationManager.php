<?php

namespace App\Modules\Bmn\Filament\Resources\Items\RelationManagers;

use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Filament\Support\RepairActions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Riwayat perbaikan sebuah barang (Operator BMN), dengan aksi memajukan tahap.
 */
class RepairsRelationManager extends RelationManager
{
    protected static string $relationship = 'repairs';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewCustody', $ownerRecord);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('bmn.repairs.history');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('reported_at', 'desc')
            ->columns([
                TextColumn::make('reported_at')->label(__('bmn.repairs.reported_at'))->dateTime('d-m-Y'),
                TextColumn::make('problem')->label(__('bmn.attributes.problem'))->limit(60),
                TextColumn::make('status')->label(__('bmn.attributes.status'))
                    ->formatStateUsing(fn (RepairStatus $state): string => $state->label())
                    ->badge()
                    ->color(fn (RepairStatus $state): string => $state->isOpen() ? 'warning' : ($state === RepairStatus::Finished ? 'success' : 'danger')),
                TextColumn::make('technician_or_vendor')->label(__('bmn.attributes.technician_or_vendor'))->placeholder('-'),
                TextColumn::make('cost')->label(__('bmn.attributes.cost'))->money('IDR', locale: 'id')->placeholder('-'),
                TextColumn::make('finished_at')->label(__('bmn.repairs.finished_at'))->dateTime('d-m-Y')->placeholder(__('bmn.repairs.open')),
            ])
            ->recordActions([RepairActions::progress()]);
    }
}
