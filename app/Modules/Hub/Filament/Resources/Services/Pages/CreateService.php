<?php

namespace App\Modules\Hub\Filament\Resources\Services\Pages;

use App\Modules\Hub\Actions\Services\CreateService as CreateServiceAction;
use App\Modules\Hub\Data\ServiceData;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateServiceAction::class)(CurrentUser::get(), ServiceData::fromArray($data));
    }

    protected function getRedirectUrl(): string
    {
        return ServiceResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
