<?php

namespace App\Shared\Events;

use App\Shared\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dipicu saat pengguna mengaktifkan atau menonaktifkan TOTP. Rahasia dan kode
 * tidak pernah ikut.
 */
final class TwoFactorChanged
{
    use Dispatchable;

    /**
     * @param  'enabled'|'disabled'  $action
     */
    public function __construct(
        public readonly User $user,
        public readonly string $action,
    ) {}
}
