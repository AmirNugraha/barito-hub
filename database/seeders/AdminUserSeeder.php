<?php

namespace Database\Seeders;

use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Akun administrator awal untuk pengembangan lokal. Data diambil dari
 * config/hub.php (INITIAL_ADMIN_* di .env). Tidak berjalan di production.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('AdminUserSeeder dilewati: hanya untuk environment local/testing.');

            return;
        }

        /** @var array{name: string, email: ?string, password: ?string, unit_code: ?string} $config */
        $config = config('hub.initial_admin');

        if (blank($config['email'])) {
            $this->command?->warn('AdminUserSeeder dilewati: INITIAL_ADMIN_EMAIL belum diisi di .env.');

            return;
        }

        $user = User::query()->firstWhere('email', $config['email']);
        $generatedPassword = null;

        if ($user === null) {
            $password = $config['password'];

            if (blank($password)) {
                $password = $generatedPassword = Str::password(20, symbols: false);
            }

            $user = User::query()->create([
                'name' => $config['name'],
                'email' => $config['email'],
                'password' => $password,
                'is_active' => true,
                'unit_id' => Unit::query()->where('code', $config['unit_code'])->value('id'),
            ]);
        }

        $user->assignRole(User::ROLE_ADMINISTRATOR);

        // Lokal tidak punya Google: admin lokal masuk lewat /masuk/darurat.
        if (! $user->is_emergency_admin && ! User::query()->where('is_emergency_admin', true)->exists()) {
            $user->forceFill(['is_emergency_admin' => true])->save();
        }

        if ($generatedPassword !== null) {
            $this->command?->info("Administrator lokal dibuat: {$user->email}");
            $this->command?->info("Sandi sementara (tampil sekali): {$generatedPassword}");
        }
    }
}
