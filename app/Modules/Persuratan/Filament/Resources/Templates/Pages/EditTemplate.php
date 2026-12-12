<?php

namespace App\Modules\Persuratan\Filament\Resources\Templates\Pages;

use App\Modules\Persuratan\Actions\Templates\DeleteTemplate;
use App\Modules\Persuratan\Actions\Templates\UpdateTemplate;
use App\Modules\Persuratan\Data\TemplateData;
use App\Modules\Persuratan\Filament\Resources\Templates\TemplateResource;
use App\Modules\Persuratan\Models\Template;
use App\Shared\Filament\PanelUser;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTemplate extends EditRecord
{
    protected static string $resource = TemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->using(function (Template $record): bool {
                app(DeleteTemplate::class)(PanelUser::get(), $record);

                return true;
            }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Template $record */
        return app(UpdateTemplate::class)(PanelUser::get(), $record, TemplateData::fromInput($data));
    }
}
