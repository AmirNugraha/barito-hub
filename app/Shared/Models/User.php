<?php

namespace App\Shared\Models;

use App\Shared\Events\TwoFactorChanged;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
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
use SensitiveParameter;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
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
 * @property bool $is_emergency_admin
 * @property string|null $password
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $last_login_at
 */
#[Fillable(['name', 'email', 'nip', 'unit_id', 'google_id', 'avatar_url', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicId, HasRoles, LogsActivity, Notifiable;

    public const ROLE_ADMINISTRATOR = 'administrator';

    public const ROLE_SERVICE_OPERATOR = 'operator_layanan';

    public const ROLE_LETTER_OPERATOR = 'operator_persuratan';

    public const ROLE_BMN_OPERATOR = 'operator_bmn';

    public const ROLE_LEADER = 'pimpinan';

    /**
     * Enam role sesuai bagian Pengguna dan peran di dokumen rancangan.
     *
     * @var list<string>
     */
    public const ROLES = [
        'pegawai',
        self::ROLE_LEADER,
        'operator_layanan',
        self::ROLE_LETTER_OPERATOR,
        self::ROLE_BMN_OPERATOR,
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
            'is_emergency_admin' => 'boolean',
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

    public function isLetterOperator(): bool
    {
        return $this->is_active && $this->hasRole(self::ROLE_LETTER_OPERATOR);
    }

    public function isBmnOperator(): bool
    {
        return $this->is_active && $this->hasRole(self::ROLE_BMN_OPERATOR);
    }

    /**
     * Pimpinan balai, kepala seksi, atau kepala subbagian: melihat dashboard dan
     * laporan sesuai cakupan unitnya (UnitScope), tanpa hak ubah.
     */
    public function isLeader(): bool
    {
        return $this->is_active && $this->hasRole(self::ROLE_LEADER);
    }

    /**
     * Pengguna dengan hak kelola atau hak lihat lintas seksi wajib TOTP (AC07).
     * Pegawai biasa di panel /persuratan dan /bmn tidak wajib.
     */
    public function requiresTwoFactor(): bool
    {
        return $this->isAdministrator() || $this->isServiceOperator() || $this->isLetterOperator()
            || $this->isBmnOperator() || $this->isLeader();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isAdministrator() || $this->isServiceOperator() || $this->isLeader(),
            // Semua pegawai aktif: pustaka template, barang, dan pinjamannya sendiri (S5, S7).
            'persuratan', 'bmn' => $this->is_active,
            default => false,
        };
    }

    /**
     * TOTP (Filament app authentication) memakai kolom terenkripsi two_factor_*.
     */
    public function hasAppAuthentication(): bool
    {
        return filled($this->two_factor_secret);
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->two_factor_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $wasEnabled = $this->hasAppAuthentication();

        $this->forceFill(['two_factor_secret' => $secret])->save();

        if ($wasEnabled !== $this->hasAppAuthentication()) {
            TwoFactorChanged::dispatch($this, $this->hasAppAuthentication() ? 'enabled' : 'disabled');
        }
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /**
     * @return array<string>|null kode pemulihan dalam bentuk hash
     */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->two_factor_recovery_codes;
    }

    /**
     * @param  array<string>|null  $codes
     */
    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['two_factor_recovery_codes' => $codes === null ? null : array_values($codes)])->save();
    }

    /**
     * Log audit hanya kolom identitas dan status; sandi dan rahasia 2FA tidak pernah dicatat.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('user')
            ->logOnly(['name', 'email', 'nip', 'unit_id', 'is_active', 'is_emergency_admin'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
