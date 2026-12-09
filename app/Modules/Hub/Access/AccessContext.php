<?php

namespace App\Modules\Hub\Access;

use App\Modules\Hub\Data\AccessRules;
use App\Shared\Models\User;

/**
 * Masukan pemeriksaan akses: siapa (boleh tamu), dari IP mana, dan aturan
 * efektif aplikasi yang dibuka.
 */
final readonly class AccessContext
{
    public function __construct(
        public AccessRules $rules,
        public ?User $user,
        public ?string $ip,
    ) {}

    public function isGuest(): bool
    {
        return $this->user === null;
    }
}
