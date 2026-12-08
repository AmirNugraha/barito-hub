<?php

namespace App\Modules\Hub\Policies;

use App\Modules\Hub\Models\Application;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Hak atas aplikasi mengikuti layanan induknya. Aturan akses aplikasi hanya
 * boleh diubah administrator.
 */
final class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator() || $user->isServiceOperator();
    }

    public function view(User $user, Application $application): bool
    {
        return Gate::forUser($user)->allows('update', $application->service);
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator() || $user->isServiceOperator();
    }

    public function update(User $user, Application $application): bool
    {
        return Gate::forUser($user)->allows('update', $application->service);
    }

    public function delete(User $user, Application $application): bool
    {
        return Gate::forUser($user)->allows('update', $application->service);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdministrator() || $user->isServiceOperator();
    }

    public function forceDelete(User $user, Application $application): bool
    {
        return false;
    }

    public function manageAccess(User $user, Application $application): bool
    {
        return $user->isAdministrator();
    }
}
