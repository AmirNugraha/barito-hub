<?php

namespace App\Modules\Bmn\Filament\Resources\Items\Pages;

use App\Modules\Bmn\Actions\AttachItemPhoto;
use App\Modules\Bmn\Actions\UpdateItem;
use App\Modules\Bmn\Data\ItemDetailsData;
use App\Modules\Bmn\Filament\Resources\Items\ItemResource;
use App\Modules\Bmn\Filament\Support\FormErrors;
use App\Modules\Bmn\Models\Item;
use App\Shared\Filament\PanelUser;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Item $record */
        $operator = PanelUser::get();
        $photo = $data['photo'] ?? null;
        unset($data['photo']);

        return FormErrors::map(FormErrors::PAGE, function () use ($operator, $record, $data, $photo): Model {
            $item = app(UpdateItem::class)($operator, $record, ItemDetailsData::fromInput($data));

            if ($photo instanceof UploadedFile) {
                $item = app(AttachItemPhoto::class)($operator, $item, $photo);
            }

            return $item;
        });
    }

    protected function getRedirectUrl(): string
    {
        return ItemResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
