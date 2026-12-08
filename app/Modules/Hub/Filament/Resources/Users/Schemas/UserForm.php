<?php

namespace App\Modules\Hub\Filament\Resources\Users\Schemas;

use App\Modules\Hub\Filament\Resources\Services\Schemas\AccessRulesFields;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label(__('hub.users.fields.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('hub.users.fields.email'))
                    ->helperText(__('hub.users.fields.email_help'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(User::class, 'email', ignoreRecord: true),
                TextInput::make('nip')
                    ->label(__('hub.users.fields.nip'))
                    ->regex('/^\d{18}$/')
                    ->length(18)
                    ->unique(User::class, 'nip', ignoreRecord: true),
                Select::make('unit_id')
                    ->label(__('hub.users.fields.unit'))
                    ->options(fn (): array => Unit::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->searchable(),
                CheckboxList::make('roles')
                    ->label(__('hub.users.fields.roles'))
                    ->options(AccessRulesFields::roleOptions())
                    ->columns(2)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label(__('hub.users.fields.is_active'))
                    ->default(true),
            ]);
    }
}
