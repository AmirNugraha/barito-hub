<?php

namespace App\Modules\Persuratan\Filament\Resources\DocumentTypes\Pages;

use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Filament\Resources\DocumentTypes\DocumentTypeResource;
use App\Modules\Persuratan\Filament\Support\ReferenceActions;
use Filament\Resources\Pages\ManageRecords;

class ManageDocumentTypes extends ManageRecords
{
    protected static string $resource = DocumentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [ReferenceActions::create(ReferenceData::DOCUMENT_TYPE)];
    }
}
