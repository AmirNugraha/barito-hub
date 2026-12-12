<?php

namespace App\Modules\Hub\Filament;

use App\Modules\Hub\Filament\Support\InitialsAvatarProvider;
use App\Modules\Hub\Http\Middleware\ApplyLoginSettings;
use App\Modules\Hub\Settings\IdentitySettings;
use App\Modules\Hub\Support\InstitutionIdentity;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel /admin untuk administrator dan operator layanan.
 *
 * Login bawaan Filament dimatikan: tamu diarahkan ke /masuk (Google) lewat rute
 * bernama "login". TOTP wajib: pengguna panel tanpa TOTP diarahkan ke halaman
 * aktivasi Filament sebelum bisa memakai panel (AC07). Kode TOTP saat login
 * diminta di /masuk/verifikasi (ADR 0003).
 */
final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()->brandName(config('app.name'))],
                isRequired: true,
            )
            ->brandName(fn (): string => __('hub.brand'))
            // Logo instansi dari Pengaturan > Identitas; tanpa logo, hanya nama yang tampil.
            ->brandLogo(function (): ?Htmlable {
                $logoUrl = InstitutionIdentity::fromSettings(app(IdentitySettings::class))->logoUrl;

                return $logoUrl === null ? null : new HtmlString(
                    view('hub::filament.brand', ['logoUrl' => $logoUrl, 'name' => __('hub.brand')])->render(),
                );
            })
            // Font dan avatar lokal: panel tidak memanggil layanan luar (UU PDP, CSP).
            ->font('Inter Variable', url: fn (): string => asset('fonts/filament/filament/inter/index.css'), provider: LocalFontProvider::class)
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->discoverResources(in: __DIR__.'/Resources', for: 'App\Modules\Hub\Filament\Resources')
            ->discoverPages(in: __DIR__.'/Pages', for: 'App\Modules\Hub\Filament\Pages')
            ->middleware([
                ApplyLoginSettings::class,
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
