<?php

namespace App\Modules\Bmn\Filament\Resources\Repairs;

use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Bmn\Filament\Resources\Repairs\Pages\ListRepairs;
use App\Modules\Bmn\Filament\Support\RepairActions;
use App\Modules\Bmn\Models\Repair;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Daftar perbaikan semua barang (Operator BMN). Laporan kerusakan dibuat
 * dari halaman detail barang.
 */
class RepairResource extends Resource
{
    protected static ?string $model = Repair::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'repairs';

    public static function getModelLabel(): string
    {
        return __('bmn.repairs.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('bmn.repairs.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('bmn.navigation.activity');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('item'))
            ->defaultSort('reported_at', 'desc')
            ->columns([
                TextColumn::make('item.inventory_code')->label(__('bmn.items.inventory_code'))->fontFamily('mono')
                    ->url(fn (Repair $record): string => ItemResource::getUrl('view', ['record' => $record->item_id])),
                TextColumn::make('item.name')->label(__('bmn.loans.item'))->searchable(),
                TextColumn::make('problem')->label(__('bmn.attributes.problem'))->limit(50),
                TextColumn::make('reported_at')->label(__('bmn.repairs.reported_at'))->dateTime('d-m-Y')->sortable(),
                TextColumn::make('status')->label(__('bmn.attributes.status'))
                    ->formatStateUsing(fn (RepairStatus $state): string => $state->label())
                    ->badge()
                    ->color(fn (RepairStatus $state): string => $state->isOpen() ? 'warning' : ($state === RepairStatus::Finished ? 'success' : 'danger')),
                TextColumn::make('cost')->label(__('bmn.attributes.cost'))->money('IDR', locale: 'id')->placeholder('-'),
                TextColumn::make('finished_at')->label(__('bmn.repairs.finished_at'))->dateTime('d-m-Y')->placeholder(__('bmn.repairs.open'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('bmn.attributes.status'))
                    ->options(ItemResource::enumOptions(RepairStatus::class)),
            ])
            ->recordActions([RepairActions::progress()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRepairs::route('/')];
    }
}
