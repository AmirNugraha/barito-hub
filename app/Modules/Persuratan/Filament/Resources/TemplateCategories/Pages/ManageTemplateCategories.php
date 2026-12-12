<?php

namespace App\Modules\Persuratan\Filament\Resources\TemplateCategories\Pages;

use App\Modules\Persuratan\Data\ReferenceData;
use App\Modules\Persuratan\Filament\Resources\TemplateCategories\TemplateCategoryResource;
use App\Modules\Persuratan\Filament\Support\ReferenceActions;
use Filament\Resources\Pages\ManageRecords;

class ManageTemplateCategories extends ManageRecords
{
    protected static string $resource = TemplateCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [ReferenceActions::create(ReferenceData::CATEGORY)];
    }
}
