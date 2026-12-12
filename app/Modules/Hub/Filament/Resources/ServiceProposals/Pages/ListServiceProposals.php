<?php

namespace App\Modules\Hub\Filament\Resources\ServiceProposals\Pages;

use App\Modules\Hub\Filament\Resources\ServiceProposals\ServiceProposalResource;
use Filament\Resources\Pages\ListRecords;

class ListServiceProposals extends ListRecords
{
    protected static string $resource = ServiceProposalResource::class;
}
