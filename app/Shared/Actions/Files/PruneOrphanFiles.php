<?php

namespace App\Shared\Actions\Files;

use App\Shared\Contracts\StoredFileReferences;
use App\Shared\Models\StoredFile;

/**
 * Menghapus berkas yatim: tidak terikat relasi fileable, tidak dirujuk modul
 * mana pun (tag "files.references"), dan lebih tua dari masa tenggang. Contohnya
 * logo yang diunggah di form Pengaturan tetapi formnya tidak disimpan.
 */
final class PruneOrphanFiles
{
    public const GRACE_HOURS = 24;

    public function __construct(private readonly DeleteStoredFile $delete) {}

    /**
     * @param  iterable<StoredFileReferences>  $references
     * @return int jumlah berkas yang dihapus
     */
    public function __invoke(iterable $references): int
    {
        $referenced = [];

        foreach ($references as $source) {
            array_push($referenced, ...$source->referencedFileIds());
        }

        $deleted = 0;

        StoredFile::query()
            ->whereNull('fileable_type')
            ->where('created_at', '<', now()->subHours(self::GRACE_HOURS))
            ->when($referenced !== [], fn ($query) => $query->whereNotIn('id', array_values(array_unique($referenced))))
            ->orderBy('created_at')
            ->each(function (StoredFile $file) use (&$deleted): void {
                ($this->delete)($file, reason: 'orphan');
                $deleted++;
            });

        return $deleted;
    }
}
