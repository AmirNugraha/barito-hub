<?php

namespace App\Modules\Bmn\Filament\Resources\Locations\Pages;

use App\Modules\Bmn\Data\MasterData;
use App\Modules\Bmn\Filament\Resources\Locations\LocationResource;
use App\Modules\Bmn\Filament\Support\MasterActions;
use Filament\Resources\Pages\ManageRecords;

class ManageLocations extends ManageRecords
{
    protected static string $resource = LocationResource::class;

    protected function getHeaderActions(): array
    {
        return [MasterActions::create(MasterData::LOCATION)];
    }
}
