<?php

use App\Shared\Events\RecordSystemError;
use App\Shared\Http\Middleware\AssignRequestId;
use App\Shared\Http\Middleware\ForceHttps;
use App\Shared\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AssignRequestId::class);
        // Global: berlaku juga untuk panel Filament dan rute Livewire.
        $middleware->append([ForceHttps::class, SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kode TOTP dan sandi tidak pernah dikembalikan ke form lewat old().
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'code']);

        $exceptions->report(function (Throwable $exception): void {
            app(RecordSystemError::class)($exception);
        });

        // Tautan unduh bertanda tangan yang kedaluwarsa atau diubah (ADR 0011): 403 dengan petunjuk.
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            return $request->expectsJson()
                ? null
                : response()->view('errors.layout', ['code' => '403', 'messageKey' => 'link_invalid'], 403);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
