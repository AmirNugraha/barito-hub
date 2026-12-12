<?php

namespace App\Modules\Persuratan\Filament\Resources\Templates;

use App\Modules\Persuratan\Actions\Templates\DeleteTemplate;
use App\Modules\Persuratan\Filament\Resources\Templates\Pages\CreateTemplate;
use App\Modules\Persuratan\Filament\Resources\Templates\Pages\EditTemplate;
use App\Modules\Persuratan\Filament\Resources\Templates\Pages\ListTemplates;
use App\Modules\Persuratan\Filament\Resources\Templates\RelationManagers\VersionsRelationManager;
use App\Modules\Persuratan\Models\Template;
use App\Modules\Persuratan\Models\TemplateCategory;
use App\Shared\Enums\FileCategory;
use App\Shared\Filament\PanelUser;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Kelola pustaka template (Operator Persuratan): data template dan versi
 * berkas DOCX. Pegawai memakai halaman Pustaka template.
 */
class TemplateResource extends Resource
{
    protected static ?string $model = Template::class;

    // URL panel memakai ULID, bukan ID angka yang bisa ditebak berurutan (ADR 0011).
    protected static ?string $recordRouteKeyName = 'public_id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function canViewAny(): bool
    {
        return Gate::allows('manage', Template::class);
    }

    public static function getModelLabel(): string
    {
        return __('persuratan.templates.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('persuratan.templates.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('persuratan.navigation.library');
    }

    public static function form(Schema $schema): Schema
    {
        $category = FileCategory::LetterTemplate;

        return $schema->components([
            Select::make('category_id')
                ->label(__('persuratan.library.category'))
                ->options(fn (): array => TemplateCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all())
                ->required(),
            TextInput::make('title')->label(__('persuratan.attributes.title'))->required()->maxLength(200),
            Textarea::make('description')->label(__('persuratan.attributes.description'))->maxLength(2000)->columnSpanFull(),
            Toggle::make('is_active')->label(__('persuratan.attributes.is_active'))->default(true),
            FileUpload::make('file')
                ->label(__('persuratan.attributes.file'))
                ->helperText(__('persuratan.templates.file_help', ['max' => $category->maxKilobytes()]))
                ->acceptedFileTypes($category->acceptedMimes())
                ->maxSize($category->maxKilobytes())
                ->storeFiles(false)
                ->required()
                ->visibleOn('create'),
            TextInput::make('notes')->label(__('persuratan.attributes.notes'))->maxLength(500)->visibleOn('create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->modifyQueryUsing(fn ($query) => $query->with(['category', 'currentVersion']))
            ->columns([
                TextColumn::make('category.name')->label(__('persuratan.library.category'))->sortable(),
                TextColumn::make('title')->label(__('persuratan.attributes.title'))->searchable()->sortable(),
                TextColumn::make('currentVersion.version')->label(__('persuratan.templates.current_version'))->prefix('v'),
                IconColumn::make('is_active')->label(__('persuratan.attributes.is_active'))->boolean(),
                TextColumn::make('updated_at')->label(__('persuratan.library.updated'))->dateTime('d-m-Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('category_id')->label(__('persuratan.library.category'))->relationship('category', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->using(function (Template $record): bool {
                    app(DeleteTemplate::class)(PanelUser::get(), $record);

                    return true;
                }),
            ]);
    }

    public static function getRelations(): array
    {
        return [VersionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTemplates::route('/'),
            'create' => CreateTemplate::route('/create'),
            'edit' => EditTemplate::route('/{record}/edit'),
        ];
    }
}
