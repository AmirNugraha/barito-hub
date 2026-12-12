<?php

namespace App\Shared\Filament;

use App\Shared\Http\Middleware\RequireTwoFactorForStaff;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Colors\Color;

/**
 * Konfigurasi bersama panel modul (/persuratan, /bmn): login lewat /masuk
 * (tanpa login bawaan Filament), sesi hub yang sama (grup middleware web),
 * TOTP wajib hanya untuk staf (RequireTwoFactorForStaff), serta font dan
 * avatar lokal tanpa layanan luar.
 */
final class ModulePanel
{
    public static function configure(Panel $panel, string $id, string $brandName): Panel
    {
        return $panel
            ->id($id)
            ->path($id)
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()->brandName(config('app.name'))],
                isRequired: true,
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireTwoFactorForStaff::class)
            ->brandName($brandName)
            ->font('Inter Variable', url: fn (): string => asset('fonts/filament/filament/inter/index.css'), provider: LocalFontProvider::class)
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->colors(['primary' => Color::Emerald])
            ->middleware([
                'web',
                AuthenticateSession::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
