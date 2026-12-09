<?php

namespace App\Modules\Hub\Access\Rules;

use App\Modules\Hub\Access\AccessContext;
use App\Modules\Hub\Access\AccessDecision;
use App\Modules\Hub\Access\AccessRule;
use App\Modules\Hub\Enums\AccessResult;

/**
 * Tamu harus login bila aplikasi wajib login, atau bila akses dibatasi per
 * peran atau unit (keduanya butuh identitas pengguna).
 */
final class LoginRequiredRule implements AccessRule
{
    public function check(AccessContext $context): AccessDecision
    {
        $rules = $context->rules;
        $needsIdentity = $rules->requiresLogin || $rules->allowedRoles !== [] || $rules->allowedUnits !== [];

        return $needsIdentity && $context->isGuest()
            ? AccessDecision::deny(AccessResult::NeedLogin)
            : AccessDecision::allow();
    }
}
