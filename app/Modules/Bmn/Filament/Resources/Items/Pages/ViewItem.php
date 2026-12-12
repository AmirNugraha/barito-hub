<?php

namespace App\Modules\Bmn\Filament\Resources\Items\Pages;

use App\Modules\Bmn\Actions\BorrowItem;
use App\Modules\Bmn\Actions\MoveItem;
use App\Modules\Bmn\Actions\RecordRepair;
use App\Modules\Bmn\Actions\ReturnItem;
use App\Modules\Bmn\Data\LoanData;
use App\Modules\Bmn\Data\RepairData;
use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\ItemStatus;
use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Bmn\Filament\Support\FormErrors;
use App\Modules\Bmn\Models\Item;
use App\Modules\Bmn\Models\Location;
use App\Shared\Filament\PanelUser;
use App\Shared\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Detail barang (AC10): data, lokasi, peminjam saat ini, dan riwayat. Aksi
 * pinjam, kembali, pindah, dan lapor kerusakan hanya untuk Operator BMN.
 */
class ViewItem extends ViewRecord
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->borrowAction(),
            $this->returnAction(),
            ActionGroup::make([
                $this->moveAction(),
                $this->repairAction(),
                EditAction::make(),
            ])->label(__('bmn.actions.more'))->button()->color('gray'),
        ];
    }

    private function item(): Item
    {
        /** @var Item $item */
        $item = $this->getRecord();

        return $item;
    }

    private function borrowAction(): Action
    {
        return Action::make('borrow')
            ->label(__('bmn.actions.borrow'))
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->visible(fn (): bool => $this->item()->isBorrowable() && Gate::allows('borrow', $this->item()))
            ->schema([
                Select::make('borrower_id')->label(__('bmn.attributes.borrower_id'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => User::query()
                        ->where('is_active', true)
                        ->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('nip', 'like', $search.'%'))
                        ->orderBy('name')
                        ->limit(20)
                        ->pluck('name', 'id')
                        ->all())
                    ->getOptionLabelUsing(fn ($value): ?string => User::query()->whereKey($value)->value('name'))
                    ->required(),
                TextInput::make('purpose')->label(__('bmn.attributes.purpose'))->required()->maxLength(255),
                DateTimePicker::make('due_at')->label(__('bmn.attributes.due_at'))
                    ->seconds(false)
                    ->default(fn (): string => now()->addDays(3)->setTime(16, 0)->format('Y-m-d H:i'))
                    ->required(),
            ])
            ->action(function (array $data): void {
                $loan = FormErrors::map(FormErrors::ACTION, fn () => app(BorrowItem::class)(PanelUser::get(), $this->item(), LoanData::fromInput($data)), ['item' => 'borrower_id']);

                Notification::make()->success()
                    ->title(__('bmn.actions.borrowed', ['code' => $this->item()->inventory_code, 'due' => $loan->due_at->format('d-m-Y H:i')]))
                    ->send();
                $this->refreshFormData([]);
            });
    }

    private function returnAction(): Action
    {
        return Action::make('return')
            ->label(__('bmn.actions.return'))
            ->icon(Heroicon::OutlinedArrowLeftEndOnRectangle)
            ->color('success')
            ->visible(fn (): bool => $this->item()->status === ItemStatus::Borrowed && Gate::allows('returnLoan', $this->item()))
            ->schema([
                Select::make('condition_in')->label(__('bmn.attributes.condition_in'))
                    ->options(ItemResource::enumOptions(ItemCondition::class))
                    ->default(fn (): string => $this->item()->condition->value)
                    ->required(),
            ])
            ->action(function (array $data): void {
                $loan = FormErrors::map(FormErrors::ACTION, fn () => app(ReturnItem::class)(
                    PanelUser::get(),
                    $this->item(),
                    ItemCondition::from((string) $data['condition_in']),
                ), ['item' => 'condition_in']);

                $late = $loan->returned_at !== null && $loan->returned_at->gt($loan->due_at);

                Notification::make()->success()
                    ->title(__($late ? 'bmn.actions.returned_late' : 'bmn.actions.returned', ['code' => $this->item()->inventory_code]))
                    ->send();
            });
    }

    private function moveAction(): Action
    {
        return Action::make('move')
            ->label(__('bmn.actions.move'))
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->visible(fn (): bool => Gate::allows('move', $this->item()))
            ->schema([
                Select::make('location_id')->label(__('bmn.items.location'))
                    ->options(fn (): array => ItemResource::locationOptions())
                    ->searchable()
                    ->required(),
                Textarea::make('notes')->label(__('bmn.actions.move_notes'))->maxLength(255),
            ])
            ->action(function (array $data): void {
                FormErrors::map(FormErrors::ACTION, fn () => app(MoveItem::class)(
                    PanelUser::get(),
                    $this->item(),
                    (int) $data['location_id'],
                    isset($data['notes']) ? (string) $data['notes'] : null,
                ));

                $location = Location::query()->find((int) $data['location_id']);

                Notification::make()->success()
                    ->title(__('bmn.actions.moved', ['code' => $this->item()->inventory_code, 'location' => $location?->label()]))
                    ->send();
            });
    }

    private function repairAction(): Action
    {
        return Action::make('repair')
            ->label(__('bmn.actions.repair'))
            ->icon(Heroicon::OutlinedWrenchScrewdriver)
            ->color('warning')
            ->visible(fn (): bool => in_array($this->item()->status, [ItemStatus::Available, ItemStatus::Inactive], true)
                && Gate::allows('repair', $this->item()))
            ->schema([
                Textarea::make('problem')->label(__('bmn.attributes.problem'))->required()->maxLength(1000),
                TextInput::make('technician_or_vendor')->label(__('bmn.attributes.technician_or_vendor'))->maxLength(150),
            ])
            ->action(function (array $data): void {
                FormErrors::map(FormErrors::ACTION, fn () => app(RecordRepair::class)(PanelUser::get(), $this->item(), RepairData::fromInput($data)), ['item' => 'problem']);

                Notification::make()->success()
                    ->title(__('bmn.actions.repair_recorded', ['code' => $this->item()->inventory_code]))
                    ->send();
            });
    }
}
