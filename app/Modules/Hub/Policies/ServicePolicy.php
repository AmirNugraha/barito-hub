<?php

namespace App\Modules\Hub\Policies;

use App\Modules\Hub\Models\Service;
use App\Shared\Models\User;

/**
 * Administrator mengelola semua layanan. Operator layanan hanya melihat dan
 * mengubah isi layanan yang ditugaskan kepadanya; aturan akses, operator,
 * urutan, tambah, dan hapus hanya untuk administrator (AC06).
 */
final class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator() || $user->isServiceOperator();
    }

    public function view(User $user, Service $service): bool
    {
        return $this->update($user, $service);
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, Service $service): bool
    {
        return $user->isAdministrator()
            || ($user->isServiceOperator() && $service->isOperatedBy($user));
    }

    public function delete(User $user, Service $service): bool
    {
        return $user->isAdministrator();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function restore(User $user, Service $service): bool
    {
        return $user->isAdministrator();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Layanan hanya dihapus lunak agar statistik lama tetap utuh.
     */
    public function forceDelete(User $user, Service $service): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function manageAccess(User $user, Service $service): bool
    {
        return $user->isAdministrator();
    }

    public function manageOperators(User $user, Service $service): bool
    {
        return $user->isAdministrator();
    }
}
