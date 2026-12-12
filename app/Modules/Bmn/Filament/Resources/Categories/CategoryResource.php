<?php

namespace App\Modules\Bmn\Filament\Resources\Categories;

use App\Modules\Bmn\Data\MasterData;
use App\Modules\Bmn\Filament\Resources\Categories\Pages\ManageCategories;
use App\Modules\Bmn\Filament\Support\MasterActions;
use App\Modules\Bmn\Models\Category;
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

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'categories';

    public static function getModelLabel(): string
    {
        return __('bmn.categories.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('bmn.categories.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('bmn.navigation.master');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('bmn.attributes.category_name'))->required()->maxLength(100),
            TextInput::make('sort_order')->label(__('bmn.attributes.sort_order'))->integer()->minValue(0)->default(0),
            Toggle::make('is_active')->label(__('bmn.attributes.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label(__('bmn.attributes.category_name'))->searchable(),
                TextColumn::make('items_count')->counts('items')->label(__('bmn.locations.items_count')),
                IconColumn::make('is_active')->label(__('bmn.attributes.is_active'))->boolean(),
            ])
            ->recordActions([MasterActions::edit(MasterData::CATEGORY)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCategories::route('/')];
    }
}
