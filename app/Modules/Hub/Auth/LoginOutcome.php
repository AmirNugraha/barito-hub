<?php

namespace App\Modules\Hub\Auth;

use App\Shared\Models\User;

/**
 * Hasil memeriksa identitas: pengguna yang diterima, atau alasan penolakan.
 */
final readonly class LoginOutcome
{
    private function __construct(
        public ?User $user,
        public ?LoginFailure $failure,
    ) {}

    public static function accepted(User $user): self
    {
        return new self($user, null);
    }

    public static function rejected(LoginFailure $failure): self
    {
        return new self(null, $failure);
    }

    public function succeeded(): bool
    {
        return $this->user !== null;
    }
}
