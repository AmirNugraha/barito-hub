<?php

namespace App\Modules\Persuratan\Filament\Resources\DocumentTypes;

use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Filament\Resources\DocumentTypes\Pages\ManageDocumentTypes;
use App\Modules\Persuratan\Filament\Support\ReferenceActions;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\NumberFormat;
use BackedEnum;
use Filament\Forms\Components\Select;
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
 * Jenis naskah: urutan nomor terpisah per jenis naskah dan tahun (ADR 0005).
 */
class DocumentTypeResource extends Resource
{
    protected static ?string $model = DocumentType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 13;

    public static function getModelLabel(): string
    {
        return __('persuratan.references.types.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('persuratan.references.types.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('persuratan.navigation.reference');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('persuratan.attributes.code'))->required()->maxLength(20),
            TextInput::make('name')->label(__('persuratan.attributes.name'))->required()->maxLength(100),
            Select::make('format_id')
                ->label(__('persuratan.attributes.format_id'))
                ->options(fn (): array => NumberFormat::query()->orderBy('name')->pluck('name', 'id')->all())
                ->required(),
            TextInput::make('sort_order')->label(__('persuratan.attributes.sort_order'))->integer()->minValue(0)->default(0),
            Toggle::make('is_active')->label(__('persuratan.attributes.is_active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->modifyQueryUsing(fn ($query) => $query->with('format'))
            ->columns([
                TextColumn::make('code')->label(__('persuratan.attributes.code'))->searchable(),
                TextColumn::make('name')->label(__('persuratan.attributes.name'))->searchable(),
                TextColumn::make('format.name')->label(__('persuratan.attributes.format_id')),
                IconColumn::make('is_active')->label(__('persuratan.attributes.is_active'))->boolean(),
            ])
            ->recordActions([ReferenceActions::edit(ReferenceData::DOCUMENT_TYPE)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageDocumentTypes::route('/')];
    }
}
