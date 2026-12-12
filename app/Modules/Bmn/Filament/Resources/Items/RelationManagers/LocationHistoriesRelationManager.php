<?php

namespace App\Modules\Bmn\Filament\Resources\Items\RelationManagers;

use App\Modules\Bmn\Models\LocationHistory;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat lokasi barang (AC10: pindah lokasi tercatat di riwayat). Hanya
 * dibaca; perpindahan dicatat lewat aksi Pindahkan.
 */
class LocationHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'locationHistories';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('bmn.locations.history');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['fromLocation', 'toLocation']))
            ->defaultSort('moved_at', 'desc')
            ->columns([
                TextColumn::make('moved_at')->label(__('bmn.locations.moved_at'))->dateTime('d-m-Y H:i'),
                TextColumn::make('from')->label(__('bmn.locations.from'))
                    ->state(fn (LocationHistory $record): string => $record->fromLocation?->label() ?? __('bmn.locations.first_placement')),
                TextColumn::make('to')->label(__('bmn.locations.to'))
                    ->state(fn (LocationHistory $record): string => $record->toLocation->label()),
                TextColumn::make('notes')->label(__('bmn.attributes.notes'))->placeholder('-'),
            ]);
    }
}
