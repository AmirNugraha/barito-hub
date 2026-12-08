<?php

namespace App\Modules\Hub\Filament\Resources\Units\Tables;

use App\Shared\Enums\UnitType;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('code')
                    ->label(__('hub.units.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('hub.units.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('hub.units.fields.type'))
                    ->badge(),
                TextColumn::make('head.name')
                    ->label(__('hub.units.fields.head'))
                    ->placeholder('-'),
                TextColumn::make('users_count')
                    ->label(__('hub.units.fields.users_count'))
                    ->counts('users')
                    ->numeric(),
                IconColumn::make('sees_all_units')
                    ->label(__('hub.units.fields.sees_all_units'))
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label(__('hub.units.fields.is_active'))
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label(__('hub.units.fields.sort_order'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('hub.units.fields.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('hub.units.fields.type'))
                    ->options(UnitType::class),
                TernaryFilter::make('is_active')
                    ->label(__('hub.units.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
