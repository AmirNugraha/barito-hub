<?php

namespace App\Modules\Hub\Filament\Resources\Services\Pages;

use App\Modules\Hub\Actions\Services\ReorderServices;
use App\Modules\Hub\Filament\Resources\Services\ServiceResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Components\Attributes\Exposed;

class ListServices extends ListRecords
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    /**
     * Urutan seret-lepas disimpan lewat Action ReorderServices.
     *
     * @param  array<int|string>  $order
     */
    #[Exposed]
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        if (! $this->getTable()->isReorderable()) {
            return;
        }

        app(ReorderServices::class)(CurrentUser::get(), $order);
    }
}
