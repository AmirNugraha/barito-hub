<?php

namespace App\Modules\Hub\Support;

use App\Modules\Hub\Settings\IdentitySettings;
use App\Shared\Contracts\StoredFileReferences;

/**
 * Logo instansi di Pengaturan > Identitas disimpan sebagai UUID di settings,
 * bukan lewat relasi fileable, sehingga perlu didaftarkan sebagai rujukan.
 */
final class IdentityFileReferences implements StoredFileReferences
{
    public function __construct(private readonly IdentitySettings $identity) {}

    public function referencedFileIds(): array
    {
        return $this->identity->logo_file_id !== null ? [$this->identity->logo_file_id] : [];
    }
}
