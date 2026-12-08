<?php

namespace App\Shared\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $nip
 * @property int|null $unit_id
 * @property string|null $google_id
 * @property string|null $avatar_url
 * @property bool $is_active
 * @property Carbon|null $last_login_at
 */
#[Fillable(['name', 'email', 'nip', 'unit_id', 'google_id', 'avatar_url', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const ROLE_ADMINISTRATOR = 'administrator';

    public const ROLE_SERVICE_OPERATOR = 'operator_layanan';

    /**
     * Enam role sesuai bagian Pengguna dan peran di dokumen rancangan.
     *
     * @var list<string>
     */
    public const ROLES = [
        'pegawai',
        'pimpinan',
        'operator_layanan',
        'operator_persuratan',
        'operator_bmn',
        self::ROLE_ADMINISTRATOR,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function isAdministrator(): bool
    {
        return $this->is_active && $this->hasRole(self::ROLE_ADMINISTRATOR);
    }

    public function isServiceOperator(): bool
    {
        return $this->is_active && $this->hasRole(self::ROLE_SERVICE_OPERATOR);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isAdministrator() || $this->isServiceOperator(),
            default => false,
        };
    }
}
