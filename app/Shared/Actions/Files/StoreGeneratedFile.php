<?php

namespace App\Shared\Actions\Files;

use App\Shared\Contracts\FileStorage;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\StoredFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Menyimpan berkas yang dibuat aplikasi sendiri (misalnya laporan XLSX) ke
 * disk privat. Berbeda dari unggahan, isinya tidak berasal dari pengguna,
 * jadi cukup dicek ekstensi dan ukurannya terhadap aturan kategori. Pemanggil
 * yang belum punya baris pemilik bisa mengisi fileable setelahnya, di dalam
 * transaksinya sendiri.
 */
final class StoreGeneratedFile
{
    public function __construct(
        private readonly FileStorage $storage,
    ) {}

    public function __invoke(string $contents, FileCategory $category, string $name, string $extension, ?Model $fileable = null): StoredFile
    {
        $mimes = $category->allowedTypes()[$extension] ?? null;

        if ($mimes === null || strlen($contents) > $category->maxKilobytes() * 1024) {
            throw new InvalidArgumentException('Berkas tidak sesuai aturan kategori '.$category->value.'.');
        }

        $id = (string) Str::uuid7();
        $path = $category->value.'/'.now()->format('Y/m').'/'.$id.'.'.$extension;

        $this->storage->put($path, $contents);

        $file = new StoredFile;
        $file->forceFill([
            'id' => $id,
            'category' => $category,
            'classification' => $category->classification(),
            'disk' => $this->storage->disk(),
            'path' => $path,
            'original_name' => Str::limit($name, 200, ''),
            'mime' => $mimes[0],
            'extension' => $extension,
            'size' => strlen($contents),
            'sha256' => hash('sha256', $contents),
            'owner_id' => null,
            'fileable_type' => $fileable?->getMorphClass(),
            'fileable_id' => $fileable?->getKey(),
        ])->save();

        return $file;
    }
}
