<?php

namespace App\Modules\Hub\Filament\Resources\Units\Schemas;

use App\Shared\Enums\UnitType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('code')
                            ->label(__('hub.units.fields.code'))
                            ->helperText(__('hub.units.help.code'))
                            ->required()
                            ->maxLength(20)
                            ->alphaDash()
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : mb_strtoupper(trim($state))),
                        TextInput::make('name')
                            ->label(__('hub.units.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Select::make('type')
                            ->label(__('hub.units.fields.type'))
                            ->options(UnitType::class)
                            ->required(),
                        Select::make('head_user_id')
                            ->label(__('hub.units.fields.head'))
                            ->relationship('head', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('sort_order')
                            ->label(__('hub.units.fields.sort_order'))
                            ->required()
                            ->integer()
                            ->minValue(0)
                            ->default(0),
                        Toggle::make('sees_all_units')
                            ->label(__('hub.units.fields.sees_all_units'))
                            ->helperText(__('hub.units.help.sees_all_units'))
                            ->default(false),
                        Toggle::make('is_active')
                            ->label(__('hub.units.fields.is_active'))
                            ->default(true),
                    ]),
            ]);
    }
}
