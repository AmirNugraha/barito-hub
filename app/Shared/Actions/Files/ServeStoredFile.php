<?php

namespace App\Shared\Actions\Files;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Contracts\FileStorage;
use App\Shared\Enums\EventOutcome;
use App\Shared\Enums\FileClassification;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Menyajikan berkas setelah hak aksesnya diperiksa StoredFilePolicy. Tamu yang
 * meminta berkas non-umum diarahkan ke halaman masuk.
 */
final class ServeStoredFile
{
    public function __construct(
        private readonly FileStorage $storage,
        private readonly EventRecorder $events,
        private readonly StreamStoredFile $stream,
    ) {}

    public function __invoke(?User $user, string $id): StreamedResponse
    {
        $file = Str::isUuid($id) ? StoredFile::query()->find($id) : null;

        if ($file === null || ! $this->storage->exists($file->path)) {
            throw new NotFoundHttpException;
        }

        if ($user === null && $file->classification !== FileClassification::Public) {
            throw new AuthenticationException;
        }

        Gate::forUser($user)->authorize('download', $file);

        if ($file->classification !== FileClassification::Public) {
            $this->events->record('file.downloaded', 'shared', EventOutcome::Success, $file, $user, [
                'category' => $file->category->value,
            ]);
        }

        return ($this->stream)($file);
    }
}
