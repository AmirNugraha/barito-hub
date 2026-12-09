<?php

namespace App\Modules\Hub\Auth;

/**
 * Alasan login ditolak. Nilainya disimpan di login_logs.reason dan
 * app_events (auth.login.failed), dan dipakai untuk pesan di /akses-ditolak.
 */
enum LoginFailure: string
{
    case GoogleDisabled = 'google_disabled';
    case GoogleFailed = 'google_failed';
    case EmailUnverified = 'email_unverified';
    case NotRegistered = 'not_registered';
    case GoogleIdMismatch = 'google_id_mismatch';
    case Inactive = 'inactive';
    case InvalidCredentials = 'invalid_credentials';
    case TwoFactorInvalid = 'mfa_invalid';
    case TwoFactorExpired = 'mfa_expired';
}
