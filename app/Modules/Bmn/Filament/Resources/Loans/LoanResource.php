<?php

namespace App\Modules\Bmn\Filament\Resources\Loans;

use App\Modules\Bmn\Actions\ReturnItem;
use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Bmn\Filament\Resources\Loans\Pages\ListLoans;
use App\Modules\Bmn\Filament\Support\FormErrors;
use App\Modules\Bmn\Models\Loan;
use App\Shared\Filament\PanelUser;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Peminjaman. Operator BMN melihat semua pinjaman dan menerima pengembalian;
 * pegawai lain hanya melihat pinjamannya sendiri ("Pinjaman saya").
 */
class LoanResource extends Resource
{
    protected static ?string $model = Loan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'loans';

    public static function getModelLabel(): string
    {
        return __('bmn.loans.model');
    }

    public static function getPluralModelLabel(): string
    {
        return Gate::allows('viewAll', Loan::class) ? __('bmn.loans.plural') : __('bmn.loans.mine');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('bmn.navigation.activity');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['item', 'borrower']);

        if (! Gate::allows('viewAll', Loan::class)) {
            $query->where('borrower_id', PanelUser::get()->id);
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        $operator = fn (): bool => Gate::allows('viewAll', Loan::class);

        return $table
            ->defaultSort('borrowed_at', 'desc')
            ->columns([
                TextColumn::make('item.inventory_code')->label(__('bmn.items.inventory_code'))->fontFamily('mono')
                    ->url(fn (Loan $record): string => ItemResource::getUrl('view', ['record' => $record->item_id])),
                TextColumn::make('item.name')->label(__('bmn.loans.item'))->searchable(),
                TextColumn::make('borrower.name')->label(__('bmn.loans.borrower'))->searchable()->visible($operator),
                TextColumn::make('purpose')->label(__('bmn.loans.purpose'))->limit(40)->toggleable(),
                TextColumn::make('borrowed_at')->label(__('bmn.loans.borrowed_at'))->dateTime('d-m-Y H:i')->sortable(),
                TextColumn::make('due_at')->label(__('bmn.loans.due_at'))->dateTime('d-m-Y H:i')->sortable()
                    ->color(fn (Loan $record): ?string => $record->isOpen() && $record->due_at->isPast() ? 'danger' : null),
                TextColumn::make('state')->label(__('bmn.loans.state'))
                    ->state(fn (Loan $record): string => self::state($record))
                    ->formatStateUsing(fn (string $state): string => __('bmn.loans.'.$state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'overdue' => 'danger',
                        'open' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('returned_at')->label(__('bmn.loans.returned_at'))->dateTime('d-m-Y H:i')->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('state')->label(__('bmn.loans.state'))
                    ->options([
                        'open' => __('bmn.loans.open'),
                        'overdue' => __('bmn.loans.overdue'),
                        'closed' => __('bmn.loans.closed'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'open' => $query->whereNull('returned_at'),
                        'overdue' => $query->whereNull('returned_at')->where('due_at', '<', now()),
                        'closed' => $query->whereNotNull('returned_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('return')
                    ->label(__('bmn.actions.return'))
                    ->icon(Heroicon::OutlinedArrowLeftEndOnRectangle)
                    ->color('success')
                    ->visible(fn (Loan $record): bool => $record->isOpen() && Gate::allows('returnLoan', $record->item))
                    ->schema([
                        Select::make('condition_in')->label(__('bmn.attributes.condition_in'))
                            ->options(ItemResource::enumOptions(ItemCondition::class))
                            ->default(fn (Loan $record): string => $record->condition_out->value)
                            ->required(),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        FormErrors::map(FormErrors::ACTION, fn (): Loan => app(ReturnItem::class)(
                            PanelUser::get(),
                            $record->item,
                            ItemCondition::from((string) $data['condition_in']),
                        ), ['item' => 'condition_in']);

                        Notification::make()->success()
                            ->title(__('bmn.actions.returned', ['code' => $record->item->inventory_code]))
                            ->send();
                    }),
            ]);
    }

    public static function state(Loan $loan): string
    {
        if (! $loan->isOpen()) {
            return 'closed';
        }

        return $loan->due_at->isPast() ? 'overdue' : 'open';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListLoans::route('/')];
    }
}
