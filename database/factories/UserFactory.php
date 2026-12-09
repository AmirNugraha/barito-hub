<?php

namespace Database\Factories;

use App\Shared\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'is_active' => true,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function withRole(string $role): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role));
    }

    public function administrator(): static
    {
        return $this->withRole(User::ROLE_ADMINISTRATOR);
    }

    /**
     * Pengguna yang sudah mengaktifkan TOTP. Kode pemulihan uji: kode-pulih-1 dan kode-pulih-2.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => AppAuthentication::make()->generateSecret(),
            'two_factor_recovery_codes' => [Hash::make('kode-pulih-1'), Hash::make('kode-pulih-2')],
        ]);
    }

    public function emergencyAdmin(): static
    {
        return $this->state(fn (array $attributes) => ['is_emergency_admin' => true])->administrator();
    }
}
