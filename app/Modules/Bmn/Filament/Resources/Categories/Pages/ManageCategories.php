<?php

namespace App\Modules\Bmn\Filament\Resources\Categories\Pages;

use App\Modules\Bmn\Data\MasterData;
use App\Modules\Bmn\Filament\Resources\Categories\CategoryResource;
use App\Modules\Bmn\Filament\Support\MasterActions;
use Filament\Resources\Pages\ManageRecords;

class ManageCategories extends ManageRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [MasterActions::create(MasterData::CATEGORY)];
    }
}
