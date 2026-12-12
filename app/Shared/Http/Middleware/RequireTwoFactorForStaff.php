<?php

namespace App\Shared\Http\Middleware;

use App\Shared\Models\User;
use Closure;
use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Pengganti middleware "TOTP wajib" Filament untuk panel /persuratan dan
 * /bmn: hanya administrator, operator, dan pimpinan yang diwajibkan
 * mengaktifkan TOTP (User::requiresTwoFactor); pegawai biasa tidak.
 */
final class RequireTwoFactorForStaff
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->requiresTwoFactor() || MultiFactorChallenge::make()->hasEnabledProviders($user)) {
            return $next($request);
        }

        return redirect()->guest(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
    }
}
