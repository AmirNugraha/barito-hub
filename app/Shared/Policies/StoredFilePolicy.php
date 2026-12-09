<?php

namespace App\Shared\Policies;

use App\Shared\Enums\FileClassification;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;

/**
 * Hak unduh berkas menurut klasifikasinya: umum untuk semua orang, internal
 * untuk pegawai aktif, terbatas untuk pemilik dan administrator.
 */
final class StoredFilePolicy
{
    public function download(?User $user, StoredFile $file): bool
    {
        return match ($file->classification) {
            FileClassification::Public => true,
            FileClassification::Internal => $user !== null && $user->is_active,
            FileClassification::Restricted => $user !== null && $user->is_active
                && ($user->getKey() === $file->owner_id || $user->isAdministrator()),
        };
    }
}
