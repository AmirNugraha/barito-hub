<?php

namespace App\Modules\Hub\Filament\Resources\ServiceProposals;

use App\Modules\Hub\Actions\Proposals\ReviewServiceProposal;
use App\Modules\Hub\Enums\ProposalStatus;
use App\Modules\Hub\Filament\Resources\ServiceProposals\Pages\ListServiceProposals;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\ServiceProposal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Peninjauan usulan layanan oleh administrator (F16). Keputusan dicatat
 * lewat ReviewServiceProposal; layanan baru dibuat terpisah di menu Layanan.
 */
class ServiceProposalResource extends Resource
{
    protected static ?string $model = ServiceProposal::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?int $navigationSort = 30;

    protected static ?string $slug = 'usulan-layanan';

    public static function getModelLabel(): string
    {
        return __('proposals.admin.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('proposals.admin.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('hub.navigation.catalog');
    }

    public static function getNavigationBadge(): ?string
    {
        if (! Gate::allows('viewAny', ServiceProposal::class)) {
            return null;
        }

        $pending = ServiceProposal::query()->where('status', ProposalStatus::Submitted)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('title')->label(__('proposals.fields.title'))->columnSpanFull(),
            TextEntry::make('description')->label(__('proposals.fields.description'))->columnSpanFull(),
            TextEntry::make('reference_url')->label(__('proposals.fields.reference_url'))->placeholder('-')->columnSpanFull(),
            TextEntry::make('user.name')->label(__('proposals.admin.proposer')),
            TextEntry::make('unit.name')->label(__('proposals.unit'))->placeholder('-'),
            TextEntry::make('created_at')->label(__('proposals.sent_at'))->dateTime('d-m-Y H:i'),
            TextEntry::make('status')->label(__('proposals.attributes.status'))->badge(),
            TextEntry::make('review_note')->label(__('proposals.review_note'))->placeholder('-'),
            TextEntry::make('reviewer.name')->label(__('proposals.admin.reviewer'))->placeholder('-'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'unit']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('proposals.fields.title'))->searchable()->limit(60),
                TextColumn::make('unit.name')->label(__('proposals.unit'))->placeholder('-'),
                TextColumn::make('user.name')->label(__('proposals.admin.proposer'))->toggleable(),
                TextColumn::make('created_at')->label(__('proposals.sent_at'))->dateTime('d-m-Y')->sortable(),
                TextColumn::make('status')->label(__('proposals.attributes.status'))->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('proposals.attributes.status'))->options(ProposalStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('review')
                    ->label(__('proposals.admin.review'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->visible(fn (ServiceProposal $record): bool => Gate::allows('review', $record))
                    ->schema([
                        Radio::make('status')->label(__('proposals.attributes.status'))
                            ->options([
                                ProposalStatus::Accepted->value => __('proposals.admin.accept'),
                                ProposalStatus::Rejected->value => __('proposals.admin.reject'),
                            ])
                            ->required(),
                        Textarea::make('review_note')->label(__('proposals.review_note'))
                            ->helperText(__('proposals.admin.note_help'))
                            ->maxLength(1000),
                    ])
                    ->action(function (ServiceProposal $record, array $data): void {
                        try {
                            $reviewed = app(ReviewServiceProposal::class)(
                                CurrentUser::get(),
                                $record,
                                (string) ($data['status'] ?? ''),
                                isset($data['review_note']) ? (string) $data['review_note'] : null,
                            );
                        } catch (ValidationException $exception) {
                            $messages = [];

                            foreach ($exception->errors() as $field => $errors) {
                                $messages['mountedActions.0.data.'.$field] = $errors;
                            }

                            throw ValidationException::withMessages($messages);
                        }

                        Notification::make()->success()
                            ->title(__('proposals.admin.reviewed', ['status' => $reviewed->status->getLabel()]))
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListServiceProposals::route('/')];
    }
}
