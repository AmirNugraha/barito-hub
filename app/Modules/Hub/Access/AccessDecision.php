<?php

namespace App\Modules\Hub\Access;

use App\Modules\Hub\Enums\AccessResult;

final readonly class AccessDecision
{
    private function __construct(public AccessResult $result) {}

    public static function allow(): self
    {
        return new self(AccessResult::Allowed);
    }

    public static function deny(AccessResult $result): self
    {
        if ($result === AccessResult::Allowed) {
            throw new \InvalidArgumentException('Penolakan membutuhkan alasan selain allowed.');
        }

        return new self($result);
    }

    public function allowed(): bool
    {
        return $this->result === AccessResult::Allowed;
    }

    public function denied(): bool
    {
        return ! $this->allowed();
    }
}
