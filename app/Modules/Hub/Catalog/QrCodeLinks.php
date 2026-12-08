<?php

namespace App\Modules\Hub\Catalog;

/**
 * Alamat yang dikodekan ke QR: beranda dan halaman layanan dengan ?src=qr (AC08).
 */
final class QrCodeLinks
{
    public static function home(): string
    {
        return route('home', ['src' => 'qr']);
    }

    public static function service(string $slug): string
    {
        return route('services.show', ['slug' => $slug, 'src' => 'qr']);
    }

    public static function filename(string $name, string $extension): string
    {
        return 'qr-'.$name.'.'.$extension;
    }
}
