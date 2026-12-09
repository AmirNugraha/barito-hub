<?php

namespace App\Modules\Hub\Auth;

/**
 * Langkah berikutnya setelah identitas diterima.
 */
enum LoginStep
{
    /** Sudah login; arahkan ke tujuan awal. */
    case Authenticated;

    /** Pengguna punya TOTP; minta kode di /masuk/verifikasi. */
    case TwoFactorRequired;
}
