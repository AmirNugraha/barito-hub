<?php

namespace Database\Seeders;

use App\Modules\Hub\Auth\LocalLogin;
use App\Modules\Hub\Models\Service;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Database\Seeder;

/**
 * Akun uji per peran untuk /masuk/uji (ADR 0012). TIDAK dipanggil
 * DatabaseSeeder; jalankan manual: php artisan db:seed --class=DemoUserSeeder.
 * Menolak berjalan di luar APP_ENV local/testing. Aman dijalankan ulang:
 * akun dicocokkan dari email, rahasia TOTP yang sudah ada dipertahankan.
 */
class DemoUserSeeder extends Seeder
{
    /**
     * @var list<array{key: string, name: string, role: string, unit: string, active?: bool, service?: string}>
     */
    public const ACCOUNTS = [
        ['key' => 'administrator', 'name' => 'Uji Administrator', 'role' => User::ROLE_ADMINISTRATOR, 'unit' => 'TU'],
        ['key' => 'operator.layanan', 'name' => 'Uji Operator Layanan (Keuangan)', 'role' => User::ROLE_SERVICE_OPERATOR, 'unit' => 'TU', 'service' => 'keuangan'],
        ['key' => 'operator.persuratan', 'name' => 'Uji Operator Persuratan', 'role' => User::ROLE_LETTER_OPERATOR, 'unit' => 'TU'],
        ['key' => 'operator.bmn', 'name' => 'Uji Operator BMN', 'role' => User::ROLE_BMN_OPERATOR, 'unit' => 'TU'],
        ['key' => 'pimpinan.balai', 'name' => 'Uji Pimpinan Balai', 'role' => User::ROLE_LEADER, 'unit' => 'PIMP'],
        ['key' => 'kepala.seksi', 'name' => 'Uji Kepala Seksi RHL', 'role' => User::ROLE_LEADER, 'unit' => 'RHL'],
        ['key' => 'pegawai', 'name' => 'Uji Pegawai PK', 'role' => 'pegawai', 'unit' => 'PK'],
        ['key' => 'nonaktif', 'name' => 'Uji Pegawai Nonaktif', 'role' => 'pegawai', 'unit' => 'PE', 'active' => false],
    ];

    public function run(): void
    {
        if (! app()->environment(LocalLogin::ENVIRONMENTS)) {
            $this->command?->error('DemoUserSeeder hanya untuk APP_ENV local atau testing. Tidak ada akun yang dibuat.');

            return;
        }

        $this->call([UnitSeeder::class, RoleSeeder::class]);

        foreach (self::ACCOUNTS as $account) {
            $user = User::query()->updateOrCreate(
                ['email' => $account['key'].'@'.LocalLogin::DOMAIN],
                [
                    'name' => $account['name'],
                    'unit_id' => Unit::query()->where('code', $account['unit'])->value('id'),
                    'is_active' => $account['active'] ?? true,
                ],
            );

            $user->syncRoles([$account['role']]);

            if ($user->requiresTwoFactor() && ! $user->hasAppAuthentication()) {
                $user->saveAppAuthenticationSecret(AppAuthentication::make()->generateSecret());
            }

            if (isset($account['service'])) {
                Service::query()->where('slug', $account['service'])->first()?->operators()->syncWithoutDetaching([$user->id]);
            }
        }

        $this->command?->info(count(self::ACCOUNTS).' akun uji siap. Aktifkan HUB_LOCAL_LOGIN=true lalu buka /masuk/uji.');
    }
}
