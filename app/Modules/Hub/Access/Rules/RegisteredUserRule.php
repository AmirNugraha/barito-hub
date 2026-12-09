<?php

namespace App\Modules\Hub\Access\Rules;

use App\Modules\Hub\Access\AccessContext;
use App\Modules\Hub\Access\AccessDecision;
use App\Modules\Hub\Access\AccessRule;
use App\Modules\Hub\Enums\AccessResult;

/**
 * Pengguna yang login harus masih terdaftar aktif. Pegawai yang dinonaktifkan
 * setelah login langsung tertolak.
 */
final class RegisteredUserRule implements AccessRule
{
    public function check(AccessContext $context): AccessDecision
    {
        if ($context->user !== null && ! $context->user->is_active) {
            return AccessDecision::deny(AccessResult::NotRegistered);
        }

        return AccessDecision::allow();
    }
}
