<?php

namespace App\Shared\Support;

use Illuminate\Support\Str;

/**
 * Pengenal publik record (ULID huruf kecil, 26 karakter) untuk URL panel dan
 * tautan unduh, pengganti ID angka yang bisa ditebak berurutan (ADR 0011).
 * ID angka tetap menjadi kunci utama dan relasi di database.
 */
final class PublicId
{
    public const LENGTH = 26;

    /** Pola rute: alfabet Crockford base32 huruf kecil. */
    public const PATTERN = '[0-9a-hjkmnp-tv-z]{26}';

    public static function generate(): string
    {
        return strtolower((string) Str::ulid());
    }

    public static function isValid(string $value): bool
    {
        return preg_match('/^'.self::PATTERN.'$/', $value) === 1;
    }
}
