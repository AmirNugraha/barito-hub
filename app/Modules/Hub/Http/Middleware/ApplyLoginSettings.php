<?php

namespace App\Modules\Hub\Http\Middleware;

use App\Modules\Hub\Settings\LoginSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batas waktu sesi dari Pengaturan > Login, dipasang sebelum StartSession agar
 * berlaku tanpa deploy.
 */
final class ApplyLoginSettings
{
    public function __construct(private readonly LoginSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        config(['session.lifetime' => max(5, $this->settings->session_lifetime)]);

        return $next($request);
    }
}
