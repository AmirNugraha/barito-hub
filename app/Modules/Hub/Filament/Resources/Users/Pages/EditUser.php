<?php

namespace App\Modules\Hub\Filament\Resources\Users\Pages;

use App\Modules\Hub\Actions\Users\UpdateUser;
use App\Modules\Hub\Data\UserData;
use App\Modules\Hub\Filament\Resources\Users\UserResource;
use App\Modules\Hub\Filament\Support\CurrentUser;
use App\Shared\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Pegawai tidak dihapus, cukup dinonaktifkan agar jejak audit tetap utuh.
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $user */
        $user = $this->getRecord();
        $data['roles'] = $user->getRoleNames()->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        return app(UpdateUser::class)(CurrentUser::get(), $record, UserData::fromArray($data));
    }
}
