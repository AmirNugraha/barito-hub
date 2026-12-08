<?php

namespace App\Modules\Hub\Actions\Users;

use App\Shared\Models\User;
use Illuminate\Validation\ValidationException;

final class RoleList
{
    /**
     * @param  list<string>  $roles
     * @return list<string>
     */
    public static function validated(array $roles): array
    {
        $roles = array_values(array_unique($roles));
        sort($roles);

        if (array_diff($roles, User::ROLES) !== []) {
            throw ValidationException::withMessages(['roles' => __('hub.users.errors.unknown_role')]);
        }

        return $roles;
    }
}
