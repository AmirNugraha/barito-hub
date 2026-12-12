<?php

namespace App\Modules\Hub\Policies;

use App\Modules\Hub\Models\ServiceProposal;
use App\Shared\Models\User;

/**
 * Usulan layanan (F16): semua pegawai aktif boleh mengusulkan dan melihat
 * usulannya sendiri; administrator meninjau semua usulan.
 */
final class ServiceProposalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function view(User $user, ServiceProposal $proposal): bool
    {
        return $user->isAdministrator() || ($user->is_active && $proposal->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function review(User $user, ServiceProposal $proposal): bool
    {
        return $user->isAdministrator() && $proposal->isPending();
    }

    public function update(User $user, ServiceProposal $proposal): bool
    {
        return false;
    }

    public function delete(User $user, ServiceProposal $proposal): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
