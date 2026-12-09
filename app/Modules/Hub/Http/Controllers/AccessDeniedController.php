<?php

namespace App\Modules\Hub\Http\Controllers;

use App\Modules\Hub\Http\DeniedNotice;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * /akses-ditolak: penjelasan penolakan akses atau login (HTTP 403).
 */
final class AccessDeniedController
{
    private const KNOWN_REASONS = [
        'results.need_login', 'results.not_registered', 'results.role_denied', 'results.unit_denied',
        'results.outside_office', 'results.unavailable',
        'login.google_disabled', 'login.google_failed', 'login.email_unverified', 'login.not_registered',
        'login.google_id_mismatch', 'login.inactive', 'login.invalid_credentials', 'login.mfa_invalid',
        'login.mfa_expired',
    ];

    public function __invoke(Request $request): Response
    {
        $notice = $request->session()->get(DeniedNotice::SESSION_KEY);
        $notice = is_array($notice) ? $notice : [];
        $reason = in_array($notice['reason'] ?? null, self::KNOWN_REASONS, true) ? $notice['reason'] : 'generic';

        return response()->view('hub::access-denied', [
            'reason' => $reason,
            'serviceName' => is_string($notice['service'] ?? null) ? $notice['service'] : null,
            'serviceSlug' => is_string($notice['service_slug'] ?? null) ? $notice['service_slug'] : null,
        ], 403);
    }
}
