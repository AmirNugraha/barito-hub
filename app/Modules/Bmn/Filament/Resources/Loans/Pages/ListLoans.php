<?php

namespace App\Modules\Bmn\Filament\Resources\Loans\Pages;

use App\Modules\Bmn\Filament\Resources\Loans\LoanResource;
use Filament\Resources\Pages\ListRecords;

class ListLoans extends ListRecords
{
    protected static string $resource = LoanResource::class;
}
