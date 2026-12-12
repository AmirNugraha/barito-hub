<?php

namespace App\Modules\Persuratan\Filament\Resources\Classifications;

use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Filament\Resources\Classifications\Pages\ManageClassifications;
use App\Modules\Persuratan\Filament\Support\ReferenceActions;
use App\Modules\Persuratan\Models\Classification;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Klasifikasi arsip (Lampiran II Permenhut 4/2026). Induk dan tingkat
 * diturunkan dari kode; isi resmi diimpor dari CSV staf TU.
 */
class ClassificationResource extends Resource
{
    protected static ?string $model = Classification::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 11;

    public static function getModelLabel(): string
    {
        return __('persuratan.references.classifications.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('persuratan.references.classifications.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('persuratan.navigation.reference');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('persuratan.attributes.code'))->required()->maxLength(60),
            TextInput::make('name')->label(__('persuratan.attributes.name'))->required()->maxLength(255),
            Toggle::make('is_active')->label(__('persuratan.attributes.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->modifyQueryUsing(fn ($query) => $query->with('parent'))
            ->columns([
                TextColumn::make('code')->label(__('persuratan.attributes.code'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('persuratan.attributes.name'))->searchable(),
                TextColumn::make('level')->label(__('persuratan.references.classifications.level')),
                TextColumn::make('parent.code')->label(__('persuratan.references.classifications.parent'))->placeholder('-'),
                IconColumn::make('is_active')->label(__('persuratan.attributes.is_active'))->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label(__('persuratan.attributes.is_active'))])
            ->recordActions([ReferenceActions::edit(ReferenceData::CLASSIFICATION)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClassifications::route('/')];
    }
}
