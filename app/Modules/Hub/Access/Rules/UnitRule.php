<?php

namespace App\Modules\Hub\Access\Rules;

use App\Modules\Hub\Access\AccessContext;
use App\Modules\Hub\Access\AccessDecision;
use App\Modules\Hub\Access\AccessRule;
use App\Modules\Hub\Enums\AccessResult;

/**
 * Bila allowed_units diisi, unit kerja pengguna harus termasuk (AC17).
 */
final class UnitRule implements AccessRule
{
    public function check(AccessContext $context): AccessDecision
    {
        $allowed = $context->rules->allowedUnits;

        if ($allowed === []) {
            return AccessDecision::allow();
        }

        $unitId = $context->user?->unit_id;

        return $unitId !== null && in_array($unitId, $allowed, true)
            ? AccessDecision::allow()
            : AccessDecision::deny(AccessResult::UnitDenied);
    }
}
