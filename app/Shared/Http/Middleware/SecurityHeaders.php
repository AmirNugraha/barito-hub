<?php

namespace App\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons (BSSN 4/2021 kategori m, AC11).
 *
 * CSP memakai nonce per request: Livewire dan Filament membacanya lewat
 * Vite::cspNonce(). 'unsafe-eval' dibutuhkan Alpine (bukan build CSP) yang
 * dipakai Filament, dan 'unsafe-inline' pada style-src dibutuhkan atribut
 * style Filament. Keduanya dicatat di ADR 0004.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);
        $headers = $response->headers;

        // Respons yang sudah menetapkan CSP sendiri (misalnya unduhan SVG) dibiarkan.
        if (! $headers->has('Content-Security-Policy')) {
            $headers->set('Content-Security-Policy', $this->policy($nonce));
        }

        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->remove('X-Powered-By');

        // Header versi PHP dipasang SAPI (expose_php), bukan oleh objek respons.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        $dev = $this->viteDevServer();
        $self = trim("'self' {$dev}");

        return implode('; ', [
            "default-src 'self'",
            "script-src {$self} 'nonce-{$nonce}' 'unsafe-eval'",
            "style-src {$self} 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src {$self} data:",
            'connect-src '.trim("'self' {$dev} ".str_replace(['http://', 'https://'], ['ws://', 'wss://'], $dev)),
            "frame-ancestors 'none'",
            "form-action 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }

    /**
     * Alamat server Vite saat `npm run dev` (berkas public/hot), hanya lokal.
     */
    private function viteDevServer(): string
    {
        $hot = public_path('hot');

        if (! app()->environment('local') || ! is_file($hot)) {
            return '';
        }

        return rtrim(trim((string) file_get_contents($hot)), '/');
    }
}
