<?php

namespace App\Shared\Filament;

use App\Shared\Models\User;

/**
 * Pengguna panel modul yang sedang login, sebagai pelaku Action.
 */
final class PanelUser
{
    public static function get(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
