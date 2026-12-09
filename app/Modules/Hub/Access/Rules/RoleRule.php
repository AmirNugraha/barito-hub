<?php

namespace App\Modules\Hub\Access\Rules;

use App\Modules\Hub\Access\AccessContext;
use App\Modules\Hub\Access\AccessDecision;
use App\Modules\Hub\Access\AccessRule;
use App\Modules\Hub\Enums\AccessResult;

/**
 * Bila allowed_roles diisi, pengguna harus punya salah satu peran itu.
 */
final class RoleRule implements AccessRule
{
    public function check(AccessContext $context): AccessDecision
    {
        $allowed = $context->rules->allowedRoles;

        if ($allowed === []) {
            return AccessDecision::allow();
        }

        if ($context->user === null || ! $context->user->hasAnyRole($allowed)) {
            return AccessDecision::deny(AccessResult::RoleDenied);
        }

        return AccessDecision::allow();
    }
}
