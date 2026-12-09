<?php

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengalihkan HTTP ke HTTPS (301) bila hub.force_https aktif (bawaan di
 * production). Pemeriksaan kesehatan /up tetap dilayani lewat HTTP.
 */
final class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('hub.force_https') && ! $request->isSecure() && ! $request->is('up')) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
