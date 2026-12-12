<?php

namespace App\Modules\Persuratan\Filament\Resources\NumberFormats\Pages;

use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Filament\Resources\NumberFormats\NumberFormatResource;
use App\Modules\Persuratan\Filament\Support\ReferenceActions;
use Filament\Resources\Pages\ManageRecords;

class ManageNumberFormats extends ManageRecords
{
    protected static string $resource = NumberFormatResource::class;

    protected function getHeaderActions(): array
    {
        return [ReferenceActions::create(ReferenceData::NUMBER_FORMAT)];
    }
}
