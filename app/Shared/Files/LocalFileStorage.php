<?php

namespace App\Shared\Files;

use App\Shared\Contracts\FileStorage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Berkas disimpan di disk privat hosting (config hub.files_disk, bawaan "local"
 * = storage/app/private). Sesuai PP 71/2019: data tetap di server Indonesia.
 */
final class LocalFileStorage implements FileStorage
{
    public function __construct(private readonly string $diskName) {}

    public function disk(): string
    {
        return $this->diskName;
    }

    public function put(string $path, string $contents): void
    {
        if (! $this->filesystem()->put($path, $contents)) {
            throw new RuntimeException('Berkas gagal disimpan.');
        }
    }

    public function readStream(string $path)
    {
        return $this->filesystem()->readStream($path) ?? throw new RuntimeException('Berkas tidak ditemukan.');
    }

    public function exists(string $path): bool
    {
        return $this->filesystem()->exists($path);
    }

    public function delete(string $path): void
    {
        $this->filesystem()->delete($path);
    }

    private function filesystem(): Filesystem
    {
        return Storage::disk($this->diskName);
    }
}
