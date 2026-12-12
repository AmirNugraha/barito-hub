<?php

namespace App\Modules\Bmn\Filament\Resources\Locations;

use App\Modules\Bmn\Data\MasterData;
use App\Modules\Bmn\Filament\Resources\Locations\Pages\ManageLocations;
use App\Modules\Bmn\Filament\Support\MasterActions;
use App\Modules\Bmn\Models\Location;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 11;

    protected static ?string $slug = 'locations';

    public static function getModelLabel(): string
    {
        return __('bmn.locations.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('bmn.locations.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('bmn.navigation.master');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('building')->label(__('bmn.attributes.building'))->required()->maxLength(100),
            TextInput::make('room')->label(__('bmn.attributes.room'))->required()->maxLength(100),
            TextInput::make('description')->label(__('bmn.attributes.description'))->maxLength(255)->columnSpanFull(),
            Toggle::make('is_active')->label(__('bmn.attributes.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('building')
            ->columns([
                TextColumn::make('building')->label(__('bmn.attributes.building'))->searchable()->sortable(),
                TextColumn::make('room')->label(__('bmn.attributes.room'))->searchable()->sortable(),
                TextColumn::make('description')->label(__('bmn.attributes.description'))->placeholder('-')->toggleable(),
                TextColumn::make('items_count')->counts('items')->label(__('bmn.locations.items_count')),
                IconColumn::make('is_active')->label(__('bmn.attributes.is_active'))->boolean(),
            ])
            ->recordActions([MasterActions::edit(MasterData::LOCATION)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageLocations::route('/')];
    }
}
