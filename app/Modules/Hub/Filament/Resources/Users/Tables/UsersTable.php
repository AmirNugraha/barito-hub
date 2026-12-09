<?php

namespace App\Modules\Hub\Filament\Resources\Users\Tables;

use App\Modules\Hub\Actions\Auth\ResetTwoFactor;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Shared\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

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
                IconColumn::make('two_factor_enabled')
                    ->label(__('hub.users.two_factor.column'))
                    ->state(fn (User $record): bool => $record->hasAppAuthentication())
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
                Action::make('resetTwoFactor')
                    ->label(__('hub.users.two_factor.reset'))
                    ->icon(Heroicon::OutlinedKey)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription(__('hub.users.two_factor.reset_confirm'))
                    ->visible(fn (User $record): bool => $record->hasAppAuthentication() && Gate::allows('update', $record))
                    ->action(function (User $record, ResetTwoFactor $reset): void {
                        $reset(CurrentUser::get(), $record);

                        Notification::make()->success()->title(__('hub.users.two_factor.reset_done'))->send();
                    }),
            ]);
    }
}
