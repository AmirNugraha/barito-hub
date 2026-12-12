<?php

namespace App\Modules\Bmn\Filament\Resources\Items\Pages;

use App\Modules\Bmn\Actions\AttachItemPhoto;
use App\Modules\Bmn\Actions\RegisterItem;
use App\Modules\Bmn\Data\ItemData;
use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Bmn\Filament\Support\FormErrors;
use App\Shared\Filament\PanelUser;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CreateItem extends CreateRecord
{
    protected static string $resource = ItemResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $operator = PanelUser::get();
        $photo = $data['photo'] ?? null;
        unset($data['photo']);

        return FormErrors::map(FormErrors::PAGE, fn (): Model => DB::transaction(function () use ($operator, $data, $photo): Model {
            $item = app(RegisterItem::class)($operator, ItemData::fromInput($data));

            if ($photo instanceof UploadedFile) {
                $item = app(AttachItemPhoto::class)($operator, $item, $photo);
            }

            return $item;
        }));
    }

    protected function getRedirectUrl(): string
    {
        return ItemResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
