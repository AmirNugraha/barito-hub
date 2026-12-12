<?php

namespace App\Modules\Persuratan\Filament\Resources\OutgoingLetters;

use App\Modules\Persuratan\Actions\CancelLetterNumber;
use App\Modules\Persuratan\Enums\LetterChannel;
use App\Modules\Persuratan\Enums\LetterStatus;
use App\Modules\Persuratan\Filament\Resources\OutgoingLetters\Pages\ListOutgoingLetters;
use App\Modules\Persuratan\Models\DocumentType;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Filament\PanelUser;
use App\Shared\Models\Unit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Register nomor surat keluar (AC09). Nomor tidak pernah diubah atau dihapus;
 * operator hanya menerbitkan dan membatalkan, keduanya lewat Action.
 */
class OutgoingLetterResource extends Resource
{
    protected static ?string $model = OutgoingLetter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'register';

    public static function getModelLabel(): string
    {
        return __('persuratan.register.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('persuratan.register.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('persuratan.navigation.register');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['documentType', 'classification', 'unit', 'operator']))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('year')->orderByDesc('id'))
            ->columns([
                TextColumn::make('full_number')->label(__('persuratan.register.columns.full_number'))
                    ->searchable()->fontFamily('mono')->copyable(),
                TextColumn::make('letter_date')->label(__('persuratan.register.columns.letter_date'))->date('d-m-Y')->sortable(),
                TextColumn::make('documentType.code')->label(__('persuratan.register.columns.document_type')),
                TextColumn::make('unit.name')->label(__('persuratan.register.columns.unit'))->toggleable(),
                TextColumn::make('subject')->label(__('persuratan.register.columns.subject'))->searchable()->limit(60)
                    ->description(fn (OutgoingLetter $record): ?string => $record->isCancelled() ? $record->cancel_reason : null),
                TextColumn::make('recipient')->label(__('persuratan.register.columns.recipient'))->limit(40)->toggleable(),
                TextColumn::make('channel')->label(__('persuratan.register.columns.channel'))
                    ->formatStateUsing(fn (LetterChannel $state): string => $state->label())->badge(),
                TextColumn::make('status')->label(__('persuratan.register.columns.status'))
                    ->formatStateUsing(fn (LetterStatus $state): string => $state->label())
                    ->badge()
                    ->color(fn (LetterStatus $state): string => $state === LetterStatus::Cancelled ? 'danger' : 'success'),
                TextColumn::make('operator.name')->label(__('persuratan.register.operator'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('document_type_id')->label(__('persuratan.register.columns.document_type'))
                    ->options(fn (): array => DocumentType::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                SelectFilter::make('channel')->label(__('persuratan.register.columns.channel'))
                    ->options(self::enumOptions(LetterChannel::cases())),
                SelectFilter::make('unit_id')->label(__('persuratan.register.columns.unit'))
                    ->options(fn (): array => Unit::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('year')->label(__('persuratan.register.year'))
                    ->options(fn (): array => OutgoingLetter::query()->distinct()->orderByDesc('year')->pluck('year', 'year')->all()),
                SelectFilter::make('status')->label(__('persuratan.register.columns.status'))
                    ->options(self::enumOptions(LetterStatus::cases())),
            ])
            ->recordActions([self::cancelAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListOutgoingLetters::route('/')];
    }

    /**
     * @param  list<LetterChannel|LetterStatus>  $cases
     * @return array<string, string>
     */
    private static function enumOptions(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    private static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label(__('persuratan.register.cancel'))
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (OutgoingLetter $record): bool => ! $record->isCancelled() && Gate::allows('cancel', $record))
            ->modalDescription(__('persuratan.register.cancel_help'))
            ->schema([
                Textarea::make('cancel_reason')
                    ->label(__('persuratan.attributes.cancel_reason'))
                    ->required()
                    ->minLength(CancelLetterNumber::REASON_MIN)
                    ->maxLength(CancelLetterNumber::REASON_MAX),
            ])
            ->action(function (OutgoingLetter $record, array $data): void {
                try {
                    $letter = app(CancelLetterNumber::class)(PanelUser::get(), $record, (string) ($data['cancel_reason'] ?? ''));
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([
                        'mountedActions.0.data.cancel_reason' => $exception->errors()['cancel_reason'] ?? [$exception->getMessage()],
                    ]);
                }

                Notification::make()->success()
                    ->title(__('persuratan.register.cancelled', ['number' => $letter->full_number]))
                    ->send();
            });
    }
}
