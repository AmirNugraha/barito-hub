<?php

namespace App\Modules\Persuratan\Filament\Resources\TemplateCategories;

use App\Modules\Persuratan\Actions\DeleteTemplateCategory;
use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Filament\Resources\TemplateCategories\Pages\ManageTemplateCategories;
use App\Modules\Persuratan\Filament\Support\ReferenceActions;
use App\Modules\Persuratan\Models\TemplateCategory;
use App\Shared\Filament\PanelUser;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class TemplateCategoryResource extends Resource
{
    protected static ?string $model = TemplateCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?int $navigationSort = 10;

    public static function getModelLabel(): string
    {
        return __('persuratan.references.categories.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('persuratan.references.categories.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('persuratan.navigation.reference');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('persuratan.attributes.name'))->required()->maxLength(100),
            TextInput::make('sort_order')->label(__('persuratan.attributes.sort_order'))->integer()->minValue(0)->default(0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->withCount('templates'))
            ->columns([
                TextColumn::make('name')->label(__('persuratan.attributes.name'))->searchable(),
                TextColumn::make('templates_count')->label(__('persuratan.references.templates_count')),
                TextColumn::make('sort_order')->label(__('persuratan.attributes.sort_order'))->sortable(),
            ])
            ->recordActions([
                ReferenceActions::edit(ReferenceData::CATEGORY),
                DeleteAction::make()->using(function (TemplateCategory $record): bool {
                    app(DeleteTemplateCategory::class)(PanelUser::get(), $record);

                    return true;
                }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTemplateCategories::route('/')];
    }
}
