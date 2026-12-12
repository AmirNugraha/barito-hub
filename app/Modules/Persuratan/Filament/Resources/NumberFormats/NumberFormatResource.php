<?php

namespace App\Modules\Persuratan\Filament\Resources\NumberFormats;

use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Filament\Resources\NumberFormats\Pages\ManageNumberFormats;
use App\Modules\Persuratan\Filament\Support\ReferenceActions;
use App\Modules\Persuratan\Models\NumberFormat;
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

/**
 * Format nomor surat. Pola diperiksa LetterNumberFormatter sebelum disimpan.
 */
class NumberFormatResource extends Resource
{
    protected static ?string $model = NumberFormat::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static ?int $navigationSort = 12;

    public static function getModelLabel(): string
    {
        return __('persuratan.references.formats.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('persuratan.references.formats.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('persuratan.navigation.reference');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('persuratan.attributes.name'))->required()->maxLength(100),
            TextInput::make('pattern')
                ->label(__('persuratan.attributes.pattern'))
                ->helperText(__('persuratan.references.formats.pattern_help'))
                ->required()
                ->maxLength(200)
                ->columnSpanFull(),
            Toggle::make('is_default')->label(__('persuratan.attributes.is_default')),
            Toggle::make('is_active')->label(__('persuratan.attributes.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('persuratan.attributes.name'))->searchable(),
                TextColumn::make('pattern')->label(__('persuratan.attributes.pattern'))->fontFamily('mono'),
                IconColumn::make('is_default')->label(__('persuratan.attributes.is_default'))->boolean(),
                IconColumn::make('is_active')->label(__('persuratan.attributes.is_active'))->boolean(),
            ])
            ->recordActions([ReferenceActions::edit(ReferenceData::NUMBER_FORMAT)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNumberFormats::route('/')];
    }
}
