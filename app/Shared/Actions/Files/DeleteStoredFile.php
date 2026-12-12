<?php

namespace App\Shared\Actions\Files;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Contracts\FileStorage;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\StoredFile;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Menghapus isi berkas dari disk dan menandai metadatanya terhapus (soft
 * delete), sehingga jejaknya tetap ada untuk audit.
 */
final class DeleteStoredFile
{
    public function __construct(
        private readonly FileStorage $storage,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @param  string|null  $reason  alasan sistem, misalnya "orphan" dari hub:prune-files
     */
    public function __invoke(StoredFile $file, ?Authenticatable $actor = null, ?string $reason = null): void
    {
        $this->storage->delete($file->path);
        $file->delete();

        $this->events->record('file.deleted', 'shared', EventOutcome::Success, $file, $actor, array_filter([
            'category' => $file->category->value,
            'reason' => $reason,
        ]));
    }
}
