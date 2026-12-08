<?php

namespace App\Shared\Policies;

use App\Shared\Models\Unit;
use App\Shared\Models\User;

/**
 * Unit kerja hanya dikelola administrator.
 */
final class UnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function view(User $user, Unit $unit): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, Unit $unit): bool
    {
        return $user->isAdministrator();
    }

    public function delete(User $user, Unit $unit): bool
    {
        return $user->isAdministrator();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdministrator();
    }
}
