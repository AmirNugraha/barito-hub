<?php

namespace App\Modules\Hub\Policies;

use App\Modules\Hub\Models\Announcement;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Pengumuman umum hanya dikelola administrator; pengumuman layanan juga boleh
 * dikelola operator layanan itu.
 */
final class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator() || $user->isServiceOperator();
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator() || $user->isServiceOperator();
    }

    public function update(User $user, Announcement $announcement): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        return $announcement->service !== null
            && Gate::forUser($user)->allows('update', $announcement->service);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdministrator();
    }
}
