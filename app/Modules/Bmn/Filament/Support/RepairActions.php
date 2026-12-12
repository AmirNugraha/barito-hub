<?php

namespace App\Modules\Bmn\Filament\Support;

use App\Modules\Bmn\Actions\UpdateRepairStatus;
use App\Modules\Bmn\Data\RepairProgressData;
use App\Modules\Bmn\Enums\ItemCondition;
use App\Modules\Bmn\Enums\RepairStatus;
use App\Modules\Bmn\Models\Repair;
use App\Shared\Filament\PanelUser;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/**
 * Aksi "Perbarui perbaikan" untuk tabel perbaikan: tahap hanya maju
 * (RepairStatus::canMoveTo) dan disimpan lewat UpdateRepairStatus.
 */
final class RepairActions
{
    public static function progress(): Action
    {
        return Action::make('progress')
            ->label(__('bmn.actions.progress'))
            ->icon(Heroicon::OutlinedWrench)
            ->visible(fn (Repair $record): bool => $record->status->isOpen() && Gate::allows('update', $record))
            ->fillForm(fn (Repair $record): array => [
                'technician_or_vendor' => $record->technician_or_vendor,
                'action_taken' => $record->action_taken,
                'cost' => $record->cost,
                'condition' => ItemCondition::Good->value,
            ])
            ->schema([
                Select::make('status')->label(__('bmn.attributes.status'))
                    ->options(fn (Repair $record): array => self::nextStages($record->status))
                    ->live()
                    ->required(),
                Textarea::make('action_taken')->label(__('bmn.attributes.action_taken'))->maxLength(1000),
                TextInput::make('technician_or_vendor')->label(__('bmn.attributes.technician_or_vendor'))->maxLength(150),
                TextInput::make('cost')->label(__('bmn.attributes.cost'))->numeric()->minValue(0)->prefix('Rp'),
                Select::make('condition')->label(__('bmn.actions.condition_after'))
                    ->options([
                        ItemCondition::Good->value => ItemCondition::Good->label(),
                        ItemCondition::MinorDamage->value => ItemCondition::MinorDamage->label(),
                    ])
                    ->visible(fn (Get $get): bool => $get('status') === RepairStatus::Finished->value),
            ])
            ->action(function (Repair $record, array $data): void {
                $repair = FormErrors::map(FormErrors::ACTION, fn (): Repair => app(UpdateRepairStatus::class)(
                    PanelUser::get(),
                    $record,
                    RepairProgressData::fromInput($data),
                ));

                Notification::make()->success()
                    ->title(__('bmn.actions.progress_saved', ['status' => $repair->status->label()]))
                    ->send();
            });
    }

    /**
     * @return array<string, string>
     */
    private static function nextStages(RepairStatus $current): array
    {
        $options = [];

        foreach (RepairStatus::cases() as $status) {
            if ($current->canMoveTo($status)) {
                $options[$status->value] = $status->label();
            }
        }

        return $options;
    }
}
