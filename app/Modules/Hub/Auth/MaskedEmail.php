<?php

namespace App\Modules\Hub\Auth;

/**
 * Menyamarkan email untuk login_logs: dua huruf pertama nama, domain utuh
 *
 * (budi.santoso@gmail.com → bu***@gmail.com). Cukup bagi staf IT untuk
 * mengenali pegawai yang belum terdaftar tanpa menyimpan email utuh.
 */
final class MaskedEmail
{
    public static function mask(?string $email): ?string
    {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $email = mb_strtolower(trim($email));
        $at = mb_strrpos($email, '@');

        if ($at === false) {
            return mb_substr($email, 0, 2).'***';
        }

        $local = mb_substr($email, 0, $at);
        $domain = mb_substr($email, $at + 1);

        return mb_substr($local, 0, min(2, max(1, mb_strlen($local) - 1))).'***@'.mb_substr($domain, 0, 60);
    }
}
