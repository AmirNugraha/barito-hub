<?php

namespace App\Modules\Hub\Filament\Support;

use App\Shared\Models\User;

/**
 * Pengguna panel yang sedang login, sebagai pelaku Action.
 */
final class CurrentUser
{
    public static function get(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    public static function isAdministrator(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdministrator();
    }
}
