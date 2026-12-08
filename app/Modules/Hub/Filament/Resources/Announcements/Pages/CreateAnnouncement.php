<?php

namespace App\Modules\Hub\Filament\Resources\Announcements\Pages;

use App\Modules\Hub\Actions\Announcements\CreateAnnouncement as CreateAnnouncementAction;
use App\Modules\Hub\Data\AnnouncementData;
use App\Modules\Hub\Filament\Resources\Announcements\AnnouncementResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateAnnouncement extends CreateRecord
{
    protected static string $resource = AnnouncementResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateAnnouncementAction::class)(CurrentUser::get(), AnnouncementData::fromArray($data));
    }
}
