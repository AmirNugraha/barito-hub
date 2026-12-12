<?php

namespace App\Modules\Hub\Auth;

use App\Shared\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Database\Eloquent\Collection;

/**
 * Masuk dengan akun uji, khusus pengujian di komputer pengembang (ADR 0012).
 * Aktif hanya bila APP_ENV local/testing DAN HUB_LOCAL_LOGIN=true. Hanya
 * akun berdomain uji (dibuat DemoUserSeeder) yang bisa dipakai; akun pegawai
 * sungguhan tidak pernah bisa dimasuki lewat jalur ini.
 */
final class LocalLogin
{
    public const DOMAIN = 'uji.barito-hub.test';

    /** Lingkungan tempat rute uji didaftarkan. Produksi dan staging tidak termasuk. */
    public const ENVIRONMENTS = ['local', 'testing'];

    public function available(): bool
    {
        return config('hub.local_login.enabled') === true && app()->environment(self::ENVIRONMENTS);
    }

    public static function isDemo(User $user): bool
    {
        return str_ends_with(mb_strtolower($user->email), '@'.self::DOMAIN);
    }

    /**
     * @return Collection<int, User>
     */
    public function accounts(): Collection
    {
        return User::query()
            ->with(['unit', 'roles'])
            ->where('email', 'like', '%@'.self::DOMAIN)
            ->orderBy('name')
            ->get();
    }

    /**
     * Kode TOTP saat ini untuk akun uji, agar langkah verifikasi tetap diuji
     * tanpa memasang aplikasi autentikator. Null untuk akun tanpa TOTP.
     */
    public function currentCode(User $user): ?string
    {
        if (! self::isDemo($user) || ! $user->hasAppAuthentication()) {
            return null;
        }

        return AppAuthentication::make()->getCurrentCode($user);
    }
}
