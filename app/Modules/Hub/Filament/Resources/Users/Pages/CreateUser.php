<?php

namespace App\Modules\Hub\Filament\Resources\Users\Pages;

use App\Modules\Hub\Actions\Users\CreateUser as CreateUserAction;
use App\Modules\Hub\Data\UserData;
use App\Modules\Hub\Filament\Resources\Users\UserResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateUserAction::class)(CurrentUser::get(), UserData::fromArray($data));
    }
}
