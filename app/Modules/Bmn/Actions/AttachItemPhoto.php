<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Models\Item;
use App\Shared\Actions\Files\DeleteStoredFile;
use App\Shared\Actions\Files\StoreUploadedFile;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Memasang atau mengganti foto barang (FileCategory::ItemPhoto, ADR 0006).
 * Berkas terikat ke barang lewat fileable, sehingga tidak dihapus
 * hub:prune-files; foto lama dihapus dari disk.
 */
final class AttachItemPhoto
{
    public function __construct(
        private readonly StoreUploadedFile $store,
        private readonly DeleteStoredFile $delete,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $operator, Item $item, UploadedFile $upload): Item
    {
        Gate::forUser($operator)->authorize('update', $item);

        $file = ($this->store)($upload, FileCategory::ItemPhoto, $operator, 'photo');

        $old = DB::transaction(function () use ($item, $file): ?StoredFile {
            /** @var Item $locked */
            $locked = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $old = $locked->photo_file_id !== null ? StoredFile::query()->find($locked->photo_file_id) : null;

            $file->forceFill(['fileable_type' => $locked->getMorphClass(), 'fileable_id' => $locked->id])->save();
            $locked->update(['photo_file_id' => $file->id]);

            return $old;
        });

        if ($old instanceof StoredFile) {
            ($this->delete)($old, $operator, 'replaced');
        }

        $item->refresh();

        $this->events->record('bmn.item.photo_updated', 'bmn', EventOutcome::Success, $item, $operator, [
            'inventory_code' => $item->inventory_code,
            'replaced' => $old !== null,
        ]);

        return $item;
    }
}
