<?php

namespace App\Modules\Hub\Policies;

use App\Shared\Models\User;

/**
 * Data pegawai, unit, dan peran hanya dikelola administrator. Pengguna tidak
 * dihapus, cukup dinonaktifkan, agar jejak audit tetap utuh.
 */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdministrator();
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
