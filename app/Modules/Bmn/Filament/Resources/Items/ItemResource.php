<?php

namespace App\Modules\Bmn\Filament\Resources\Items;

use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Filament\Resources\Items\Pages\CreateItem;
use App\Modules\Bmn\Filament\Resources\Items\Pages\EditItem;
use App\Modules\Bmn\Filament\Resources\Items\Pages\ListItems;
use App\Modules\Bmn\Filament\Resources\Items\Pages\ViewItem;
use App\Modules\Bmn\Filament\Resources\Items\RelationManagers\LoansRelationManager;
use App\Modules\Bmn\Filament\Resources\Items\RelationManagers\LocationHistoriesRelationManager;
use App\Modules\Bmn\Filament\Resources\Items\RelationManagers\RepairsRelationManager;
use App\Modules\Bmn\Models\Category;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Location;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\Unit;
use App\Shared\Support\SignedLink;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Barang BMN (AC10). Semua pegawai aktif melihat daftar dan detail; Operator
 * BMN mendaftarkan, mengubah data, dan mencatat pinjam, kembali, pindah, dan
 * perbaikan lewat Action. Slug "items" agar /bmn/barang/{kode} tetap milik
 * rute label QR.
 */
class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    // URL panel memakai ULID, bukan ID angka yang bisa ditebak berurutan (ADR 0011).
    protected static ?string $recordRouteKeyName = 'public_id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'items';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('bmn.items.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('bmn.items.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('bmn.navigation.items');
    }

    /**
     * @return array<string, string>
     */
    public static function enumOptions(string $enum): array
    {
        $options = [];

        foreach ($enum::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('bmn.items.identity'))->columns(2)->schema([
                TextInput::make('name')->label(__('bmn.attributes.name'))->required()->maxLength(150)->columnSpanFull(),
                Select::make('category_id')->label(__('bmn.items.category'))
                    ->options(fn (): array => Category::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->required(),
                Select::make('unit_id')->label(__('bmn.items.unit'))
                    ->options(fn (): array => Unit::query()->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->required(),
                Select::make('location_id')->label(__('bmn.items.location'))
                    ->options(fn (): array => self::locationOptions())
                    ->searchable()
                    ->required()
                    ->visibleOn('create'),
                Select::make('condition')->label(__('bmn.attributes.condition'))
                    ->options(self::enumOptions(ItemCondition::class))
                    ->default(ItemCondition::Good->value)
                    ->required()
                    ->visibleOn('create'),
                TextInput::make('asset_code')->label(__('bmn.attributes.asset_code'))->maxLength(30),
                TextInput::make('nup')->label(__('bmn.attributes.nup'))->integer()->minValue(1),
                TextInput::make('brand')->label(__('bmn.attributes.brand'))->maxLength(100),
                TextInput::make('model')->label(__('bmn.attributes.model'))->maxLength(100),
                TextInput::make('serial_number')->label(__('bmn.attributes.serial_number'))->maxLength(100),
                TextInput::make('acquisition_year')->label(__('bmn.attributes.acquisition_year'))->integer()->minValue(1950)->maxValue((int) now()->year),
                Textarea::make('notes')->label(__('bmn.attributes.notes'))->maxLength(2000)->columnSpanFull(),
                FileUpload::make('photo')
                    ->label(__('bmn.attributes.photo'))
                    ->helperText(__('bmn.items.photo_help', ['max' => FileCategory::ItemPhoto->maxKilobytes()]))
                    ->image()
                    ->acceptedFileTypes(FileCategory::ItemPhoto->acceptedMimes())
                    ->maxSize(FileCategory::ItemPhoto->maxKilobytes())
                    ->storeFiles(false)
                    ->dehydrated()
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('bmn.items.identity'))->columns(3)->schema([
                TextEntry::make('inventory_code')->label(__('bmn.items.inventory_code'))->fontFamily('mono')->copyable(),
                TextEntry::make('name')->label(__('bmn.attributes.name')),
                TextEntry::make('category.name')->label(__('bmn.items.category')),
                TextEntry::make('unit.name')->label(__('bmn.items.unit')),
                TextEntry::make('asset_code')->label(__('bmn.attributes.asset_code'))->placeholder('-'),
                TextEntry::make('nup')->label(__('bmn.attributes.nup'))->placeholder('-'),
                TextEntry::make('brand')->label(__('bmn.attributes.brand'))->placeholder('-'),
                TextEntry::make('model')->label(__('bmn.attributes.model'))->placeholder('-'),
                TextEntry::make('serial_number')->label(__('bmn.attributes.serial_number'))->placeholder('-'),
                TextEntry::make('acquisition_year')->label(__('bmn.attributes.acquisition_year'))->placeholder('-'),
                TextEntry::make('notes')->label(__('bmn.attributes.notes'))->placeholder('-')->columnSpan(2),
                ImageEntry::make('photo_file_id')
                    ->label(__('bmn.attributes.photo'))
                    ->state(fn (Item $record): ?string => $record->photo_file_id !== null ? SignedLink::route('files.show', ['file' => $record->photo_file_id]) : null)
                    ->imageHeight(160)
                    ->placeholder(__('bmn.items.no_photo'))
                    ->columnSpanFull(),
            ]),
            Section::make(__('bmn.items.placement'))->columns(3)->schema([
                TextEntry::make('location')->label(__('bmn.items.location'))
                    ->state(fn (Item $record): string => $record->location->label()),
                TextEntry::make('condition')->label(__('bmn.attributes.condition'))
                    ->formatStateUsing(fn (ItemCondition $state): string => $state->label())
                    ->badge()
                    ->color(fn (ItemCondition $state): string => self::conditionColor($state)),
                TextEntry::make('status')->label(__('bmn.attributes.status'))
                    ->formatStateUsing(fn (ItemStatus $state): string => $state->label())
                    ->badge()
                    ->color(fn (ItemStatus $state): string => self::statusColor($state)),
            ]),
            Section::make(__('bmn.items.custody'))->columns(3)
                ->visible(fn (Item $record): bool => Gate::allows('viewCustody', $record))
                ->schema([
                    TextEntry::make('openLoan.borrower.name')->label(__('bmn.items.borrower'))->placeholder(__('bmn.items.not_borrowed')),
                    TextEntry::make('openLoan.borrowed_at')->label(__('bmn.items.borrowed_at'))->dateTime('d-m-Y H:i')->placeholder('-'),
                    TextEntry::make('openLoan.due_at')->label(__('bmn.items.due_at'))->dateTime('d-m-Y H:i')->placeholder('-')
                        ->color(fn (Item $record): ?string => $record->openLoan?->due_at->isPast() ? 'danger' : null),
                ]),
            Section::make(__('bmn.items.custody'))
                ->visible(fn (Item $record): bool => ! Gate::allows('viewCustody', $record))
                ->schema([
                    TextEntry::make('loan_state')->hiddenLabel()
                        ->state(fn (Item $record): string => $record->openLoan !== null
                            ? __('bmn.items.borrowed_short', ['due' => $record->openLoan->due_at->format('d-m-Y')])
                            : __('bmn.items.not_borrowed')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'location', 'unit']))
            ->defaultSort('inventory_code')
            ->columns([
                TextColumn::make('inventory_code')->label(__('bmn.items.inventory_code'))->fontFamily('mono')->searchable()->sortable(),
                TextColumn::make('name')->label(__('bmn.attributes.name'))->searchable(['name', 'brand', 'model', 'serial_number', 'asset_code'])->sortable()
                    ->description(fn (Item $record): ?string => trim($record->brand.' '.$record->model) ?: null),
                TextColumn::make('category.name')->label(__('bmn.items.category'))->toggleable(),
                TextColumn::make('location')->label(__('bmn.items.location'))
                    ->state(fn (Item $record): string => $record->location->label()),
                TextColumn::make('unit.name')->label(__('bmn.items.unit'))->toggleable(),
                TextColumn::make('condition')->label(__('bmn.attributes.condition'))
                    ->formatStateUsing(fn (ItemCondition $state): string => $state->label())
                    ->badge()
                    ->color(fn (ItemCondition $state): string => self::conditionColor($state)),
                TextColumn::make('status')->label(__('bmn.attributes.status'))
                    ->formatStateUsing(fn (ItemStatus $state): string => $state->label())
                    ->badge()
                    ->color(fn (ItemStatus $state): string => self::statusColor($state)),
            ])
            ->filters([
                SelectFilter::make('category_id')->label(__('bmn.items.category'))
                    ->options(fn (): array => Category::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                SelectFilter::make('location_id')->label(__('bmn.items.location'))
                    ->options(fn (): array => self::locationOptions(activeOnly: false))
                    ->searchable(),
                SelectFilter::make('unit_id')->label(__('bmn.items.unit'))
                    ->options(fn (): array => Unit::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                SelectFilter::make('status')->label(__('bmn.attributes.status'))->options(self::enumOptions(ItemStatus::class)),
                SelectFilter::make('condition')->label(__('bmn.attributes.condition'))->options(self::enumOptions(ItemCondition::class)),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->toolbarActions([
                BulkAction::make('printLabels')
                    ->label(__('bmn.actions.print_labels'))
                    ->icon(Heroicon::OutlinedQrCode)
                    ->visible(fn (): bool => Gate::allows('printLabels', Item::class))
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records, $livewire) => $livewire->redirect(
                        route('bmn.labels.print', ['items' => $records->pluck('public_id')->implode(',')]),
                    )),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LocationHistoriesRelationManager::class,
            LoansRelationManager::class,
            RepairsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListItems::route('/'),
            'create' => CreateItem::route('/create'),
            'view' => ViewItem::route('/{record}'),
            'edit' => EditItem::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function locationOptions(bool $activeOnly = true): array
    {
        return Location::query()
            ->when($activeOnly, fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('building')
            ->orderBy('room')
            ->get()
            ->mapWithKeys(fn (Location $location): array => [$location->id => $location->label()])
            ->all();
    }

    public static function conditionColor(ItemCondition $condition): string
    {
        return match ($condition) {
            ItemCondition::Good => 'success',
            ItemCondition::MinorDamage => 'warning',
            ItemCondition::MajorDamage => 'danger',
        };
    }

    public static function statusColor(ItemStatus $status): string
    {
        return match ($status) {
            ItemStatus::Available => 'success',
            ItemStatus::Borrowed => 'info',
            ItemStatus::UnderRepair => 'warning',
            ItemStatus::Inactive => 'gray',
        };
    }
}
