<?php

namespace App\Shared\Actions\Files;

use App\Shared\Contracts\FileStorage;
use App\Shared\Enums\FileClassification;
use App\Shared\Models\StoredFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Membuat respons unduhan untuk berkas yang hak aksesnya SUDAH diperiksa oleh
 * pemanggil (ServeStoredFile lewat StoredFilePolicy, atau Action modul lewat
 * Policy-nya sendiri).
 */
final class StreamStoredFile
{
    public function __construct(
        private readonly FileStorage $storage,
    ) {}

    public function __invoke(StoredFile $file): StreamedResponse
    {
        if (! $this->storage->exists($file->path)) {
            throw new NotFoundHttpException;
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
