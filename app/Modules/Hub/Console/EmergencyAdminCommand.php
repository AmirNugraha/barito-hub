<?php

namespace App\Modules\Hub\Console;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Membuat atau mereset satu akun administrator darurat (login /masuk/darurat
 * dengan kata sandi dan TOTP). Sandi acak ditampilkan sekali dan tidak dicatat.
 */
final class EmergencyAdminCommand extends Command
{
    protected $signature = 'hub:emergency-admin
        {email : Email akun darurat}
        {--name=Administrator Darurat : Nama tampilan}
        {--replace : Cabut tanda darurat dari akun lain}';

    protected $description = 'Membuat atau mereset akun administrator darurat (sandi minimal 12 karakter)';

    public function handle(EventRecorder $events): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }

        $others = User::query()->where('is_emergency_admin', true)->where('email', '!=', $email);

        if ($others->exists() && ! $this->option('replace')) {
            $this->error('Sudah ada akun darurat lain. Jalankan dengan --replace untuk menggantinya.');

            return self::FAILURE;
        }

        $password = $this->generatePassword();

        $user = DB::transaction(function () use ($others, $email, $password): User {
            $others->update(['is_emergency_admin' => false]);

            $user = User::query()->firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => $user->exists ? $user->name : (string) $this->option('name'),
                'password' => $password,
                'is_active' => true,
                'is_emergency_admin' => true,
            ])->save();
            $user->assignRole(User::ROLE_ADMINISTRATOR);

            return $user;
        });

        $events->record('user.emergency_admin_set', 'hub', EventOutcome::Success, $user, metadata: [
            'replaced_others' => (bool) $this->option('replace'),
        ]);

        $this->info("Akun darurat siap: {$user->email}");
        $this->warn("Sandi (tampil sekali, simpan di tempat aman): {$password}");
        $this->line('Masuk lewat /masuk/darurat. TOTP wajib diaktifkan saat pertama membuka panel.');

        return self::SUCCESS;
    }

    private function generatePassword(): string
    {
        do {
            $password = Str::password(20);
        } while (Validator::make(['password' => $password], [
            'password' => [Password::min(12)->mixedCase()->numbers()->symbols()],
        ])->fails());

        return $password;
    }
}
