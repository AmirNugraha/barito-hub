<?php

namespace App\Modules\Hub\Filament\Resources\Services\Pages;

use App\Modules\Hub\Actions\Services\AssignServiceOperators;
use App\Modules\Hub\Actions\Services\DeleteService;
use App\Modules\Hub\Actions\Services\RestoreService;
use App\Modules\Hub\Actions\Services\UpdateService;
use App\Modules\Hub\Data\ServiceData;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Resources\Services\Tables\ServicesTable;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Service;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * @property Service $record
 */
class EditService extends EditRecord
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('access')
                ->label(__('hub.access.nav'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->url(fn (): string => ServiceResource::getUrl('access', ['record' => $this->getRecord()]))
                ->visible(fn (): bool => Gate::allows('manageAccess', $this->getRecord())),
            ServicesTable::qrAction('png')->record(fn (): Model => $this->getRecord()),
            ServicesTable::qrAction('svg')->record(fn (): Model => $this->getRecord()),
            DeleteAction::make()
                ->using(function (Service $record): bool {
                    app(DeleteService::class)(CurrentUser::get(), $record);

                    return true;
                }),
            RestoreAction::make()
                ->using(function (Service $record): bool {
                    app(RestoreService::class)(CurrentUser::get(), $record);

                    return true;
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Service $service */
        $service = $this->getRecord();

        $data['tags'] = $service->tags()->pluck('name')->all();
        $data['operator_ids'] = $service->operators()->pluck('users.id')->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Service $record */
        $actor = CurrentUser::get();

        return DB::transaction(function () use ($actor, $record, $data): Service {
            $service = app(UpdateService::class)($actor, $record, ServiceData::fromArray($data));

            if (array_key_exists('operator_ids', $data) && Gate::forUser($actor)->allows('manageOperators', $service)) {
                app(AssignServiceOperators::class)($actor, $service, (array) $data['operator_ids']);
            }

            return $service;
        });
    }
}
