<?php

namespace App\Modules\Hub\Filament\Resources\Users\Tables;

use App\Shared\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->modifyQueryUsing(fn ($query) => $query->with(['unit', 'roles']))
            ->columns([
                TextColumn::make('name')
                    ->label(__('hub.users.fields.name'))
                    ->description(fn (User $record): string => $record->email)
                    ->searchable(['name', 'email', 'nip'])
                    ->sortable(),
                TextColumn::make('unit.code')
                    ->label(__('hub.users.fields.unit'))
                    ->badge()
                    ->placeholder('-'),
                TextColumn::make('roles.name')
                    ->label(__('hub.users.fields.roles'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('hub.roles.'.$state)),
                IconColumn::make('is_active')
                    ->label(__('hub.users.fields.is_active'))
                    ->boolean(),
                TextColumn::make('last_login_at')
                    ->label(__('hub.users.fields.last_login_at'))
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label(__('hub.users.fields.unit'))
                    ->relationship('unit', 'name'),
                TernaryFilter::make('is_active')
                    ->label(__('hub.users.fields.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
