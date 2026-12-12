<?php

namespace App\Modules\Persuratan\Policies;

use App\Modules\Persuratan\Models\Template;
use App\Modules\Persuratan\Models\TemplateVersion;
use App\Shared\Models\User;

/**
 * Pustaka template (AC09): semua pegawai aktif melihat dan mengunduh versi
 * aktif template yang aktif; Operator Persuratan mengelola template dan
 * semua versinya.
 */
final class TemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Template $template): bool
    {
        return $user->isLetterOperator() || $this->isPublished($user, $template);
    }

    /**
     * Mengelola pustaka (menu Template di panel, unggah versi, ubah data).
     */
    public function manage(User $user): bool
    {
        return $user->isLetterOperator();
    }

    public function create(User $user): bool
    {
        return $user->isLetterOperator();
    }

    public function update(User $user, Template $template): bool
    {
        return $user->isLetterOperator();
    }

    public function delete(User $user, Template $template): bool
    {
        return $user->isLetterOperator();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Unduh versi aktif template. Rute unduh ada di luar panel, jadi hak
     * operator atas template yang belum terbit mensyaratkan TOTP aktif.
     */
    public function download(User $user, Template $template): bool
    {
        return $template->current_version_id !== null
            && ($this->operatorDownload($user) || $this->isPublished($user, $template));
    }

    /**
     * Unduh satu versi tertentu: versi lama hanya untuk operator.
     */
    public function downloadVersion(User $user, TemplateVersion $version): bool
    {
        if ($this->operatorDownload($user)) {
            return true;
        }

        $template = $version->template;

        return $template->current_version_id === $version->id && $this->isPublished($user, $template);
    }

    private function operatorDownload(User $user): bool
    {
        return $user->isLetterOperator() && $user->hasAppAuthentication();
    }

    private function isPublished(User $user, Template $template): bool
    {
        return $user->is_active && $template->is_active && $template->current_version_id !== null && ! $template->trashed();
    }
}
