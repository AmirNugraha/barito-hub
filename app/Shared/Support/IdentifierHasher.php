<?php

namespace App\Shared\Support;

/**
 * Menyamarkan pengenal pribadi (IP, email) dengan HMAC-SHA256 berkunci APP_KEY,
 * sehingga statistik tetap bisa dikelompokkan tanpa menyimpan nilai mentah.
 */
final class IdentifierHasher
{
    public function __construct(private readonly string $key) {}

    public function hash(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return hash_hmac('sha256', mb_strtolower(trim($value)), $this->key);
    }
}
