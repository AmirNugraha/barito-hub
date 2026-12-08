<?php

namespace App\Modules\Hub\Models;

use App\Modules\Hub\Data\AccessRules;
use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Policies\ApplicationPolicy;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Tautan aplikasi di dalam satu layanan. URL tujuan tidak pernah dicetak di
 * HTML katalog; pengguna selalu diarahkan lewat /go/{slug}.
 *
 * @property int $id
 * @property int $service_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $url
 * @property string|null $icon_path
 * @property string|null $owner_unit
 * @property bool $inherit_access
 * @property bool $requires_login
 * @property NetworkScope $network_scope
 * @property array<array-key, string>|null $allowed_roles
 * @property array<array-key, int|string>|null $allowed_units
 * @property bool $is_active
 * @property int $sort_order
 * @property bool $health_check_enabled
 * @property-read Service $service
 */
#[Fillable([
    'service_id', 'name', 'slug', 'description', 'url', 'icon_path', 'owner_unit', 'inherit_access',
    'requires_login', 'network_scope', 'allowed_roles', 'allowed_units', 'is_active', 'sort_order',
    'health_check_enabled',
])]
#[UseFactory(ApplicationFactory::class)]
#[UsePolicy(ApplicationPolicy::class)]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inherit_access' => 'boolean',
            'requires_login' => 'boolean',
            'network_scope' => NetworkScope::class,
            'allowed_roles' => 'array',
            'allowed_units' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'health_check_enabled' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    /**
     * Aturan akses yang berlaku: milik layanan bila inherit_access menyala,
     * selain itu milik aplikasi sendiri (AC04).
     */
    public function effectiveAccess(): AccessRules
    {
        if ($this->inherit_access) {
            return $this->service->accessRules();
        }

        return new AccessRules(
            requiresLogin: $this->requires_login,
            networkScope: $this->network_scope,
            allowedRoles: array_values($this->allowed_roles ?? []),
            allowedUnits: array_values(array_map(intval(...), $this->allowed_units ?? [])),
        );
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('application')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
