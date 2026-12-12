<?php

namespace App\Shared\Policies;

use App\Shared\Contracts\UnitReferences;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Contracts\Container\Container;

/**
 * Unit kerja hanya dikelola administrator. Unit yang masih dirujuk modul
 * (tag "units.references", misalnya register nomor surat) tidak bisa dihapus.
 */
final class UnitPolicy
{
    public function __construct(private readonly Container $app) {}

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
        if (! $user->isAdministrator()) {
            return false;
        }

        /** @var UnitReferences $references */
        foreach ($this->app->tagged('units.references') as $references) {
            if ($references->isReferenced($unit)) {
                return false;
            }
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdministrator();
    }
}
