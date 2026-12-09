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
use Symfony\Component\HttpFoundation\HeaderUtils;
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

        $stream = $this->storage->readStream($file->path);

        return new StreamedResponse(function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        }, 200, $this->headers($file));
    }

    /**
     * @return array<string, string>
     */
    private function headers(StoredFile $file): array
    {
        $inline = $file->category->isImage();
        $ascii = Str::ascii($file->original_name);
        $headers = [
            'Content-Type' => $file->mime,
            'Content-Length' => (string) $file->size,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
                $file->original_name,
                preg_replace('/[^\x20-\x7e]|[%\/\\\\]/', '_', $ascii) ?: 'berkas',
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $file->classification === FileClassification::Public ? 'public, max-age=86400' : 'private, no-store',
            'ETag' => '"'.$file->sha256.'"',
        ];

        if ($file->isSvg()) {
            // SVG yang dibuka langsung tidak boleh menjalankan apa pun.
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return $headers;
    }
}
