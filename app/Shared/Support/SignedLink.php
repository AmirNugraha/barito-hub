<?php

namespace App\Shared\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Tautan unduh bertanda tangan dan berbatas waktu (ADR 0011). Tanda tangan
 * relatif (tanpa host), sehingga tetap sah di balik proxy. Rute tujuannya
 * memakai middleware signed:relative DAN tetap memeriksa login serta Policy.
 *
 * Waktu kedaluwarsa dibulatkan ke jendela tetap, sehingga tautan yang sama
 * dibentuk ulang selama satu jendela dan bisa di-cache browser. Masa berlaku
 * nyata antara ttl dan 2 x ttl menit sejak halaman dibuka.
 */
final class SignedLink
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function route(string $name, array $parameters = []): string
    {
        return URL::temporarySignedRoute($name, self::expiresAt(), $parameters, absolute: false);
    }

    public static function expiresAt(): Carbon
    {
        $window = self::ttlMinutes() * 60;
        $bucket = intdiv(Carbon::now()->getTimestamp(), $window);

        return Carbon::createFromTimestamp(($bucket + 2) * $window, config('app.timezone'));
    }

    public static function ttlMinutes(): int
    {
        return max(1, (int) config('filesystems.signed_link_minutes', 30));
    }
}
