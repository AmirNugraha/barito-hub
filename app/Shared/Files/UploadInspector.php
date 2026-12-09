<?php

namespace App\Shared\Files;

use App\Shared\Enums\FileCategory;
use Illuminate\Validation\ValidationException;

/**
 * Memeriksa berkas unggahan terhadap aturan kategorinya. MIME dideteksi dari
 * isi berkas (finfo), bukan dari klien, dan harus cocok dengan ekstensinya.
 */
final class UploadInspector
{
    /**
     * @return array{extension: string, mime: string, size: int}
     *
     * @throws ValidationException
     */
    public function inspect(string $path, string $originalName, FileCategory $category, string $field = 'file'): array
    {
        $fail = fn (string $key, array $replace = []): ValidationException => ValidationException::withMessages([
            $field => __('files.'.$key, $replace),
        ]);

        if (! is_file($path) || ! is_readable($path)) {
            throw $fail('unreadable');
        }

        $size = (int) filesize($path);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowed = $category->allowedTypes();

        if ($size === 0) {
            throw $fail('empty');
        }

        if ($size > $category->maxKilobytes() * 1024) {
            throw $fail('too_large', ['max' => $category->maxKilobytes()]);
        }

        if (! array_key_exists($extension, $allowed)) {
            throw $fail('extension', ['allowed' => implode(', ', array_keys($allowed))]);
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);

        if (! in_array($mime, $allowed[$extension], true)) {
            throw $fail('mismatch');
        }

        if ($category->isImage() && $extension !== 'svg' && $this->isBrokenImage($path)) {
            throw $fail('mismatch');
        }

        return ['extension' => $extension === 'jpeg' ? 'jpg' : $extension, 'mime' => $extension === 'svg' ? 'image/svg+xml' : $mime, 'size' => $size];
    }

    private function isBrokenImage(string $path): bool
    {
        $info = @getimagesize($path);

        return $info === false || $info[0] < 1 || $info[1] < 1 || $info[0] > 8000 || $info[1] > 8000;
    }
}
