<?php

namespace App\Modules\Bmn\Policies;

use App\Modules\Bmn\Models\Repair;
use App\Shared\Models\User;

/**
 * Perbaikan: hanya Operator BMN. Laporan kerusakan dibuat lewat RecordRepair
 * (BmnPolicy::repair); tahapnya maju lewat UpdateRepairStatus.
 */
final class RepairPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBmnOperator();
    }

    public function view(User $user, Repair $repair): bool
    {
        return $user->isBmnOperator();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Repair $repair): bool
    {
        return $user->isBmnOperator();
    }

    public function delete(User $user, Repair $repair): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
