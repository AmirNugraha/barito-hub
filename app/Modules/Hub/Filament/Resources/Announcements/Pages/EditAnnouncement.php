<?php

namespace App\Modules\Hub\Filament\Resources\Announcements\Pages;

use App\Modules\Hub\Actions\Announcements\DeleteAnnouncement;
use App\Modules\Hub\Actions\Announcements\UpdateAnnouncement;
use App\Modules\Hub\Data\AnnouncementData;
use App\Modules\Hub\Filament\Resources\Announcements\AnnouncementResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Modules\Hub\Models\Announcement;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditAnnouncement extends EditRecord
{
    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(function (Announcement $record): bool {
                    app(DeleteAnnouncement::class)(CurrentUser::get(), $record);

                    return true;
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Announcement $record */
        return app(UpdateAnnouncement::class)(CurrentUser::get(), $record, AnnouncementData::fromArray($data));
    }
}
