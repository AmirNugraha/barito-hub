<?php

namespace App\Shared\Policies;

use App\Shared\Enums\FileClassification;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;

/**
 * Hak unduh berkas menurut klasifikasinya: umum untuk semua orang, internal
 * untuk pegawai aktif, terbatas untuk pemilik dan administrator. Kategori
 * yang punya rute modul sendiri (FileCategory::hasDedicatedRoute) ditolak di sini.
 */
final class StoredFilePolicy
{
    public function download(?User $user, StoredFile $file): bool
    {
        if ($file->category->hasDedicatedRoute()) {
            return false;
        }

        return match ($file->classification) {
            FileClassification::Public => true,
            FileClassification::Internal => $user !== null && $user->is_active,
            FileClassification::Restricted => $user !== null && $user->is_active
                && ($user->getKey() === $file->owner_id || $user->isAdministrator()),
        };
    }
}
