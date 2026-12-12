<?php

namespace App\Modules\Hub\Models;

use App\Modules\Hub\Data\AccessRules;
use App\Modules\Hub\Enums\NetworkScope;
use App\Modules\Hub\Policies\ServicePolicy;
use App\Shared\Models\Concerns\HasPublicId;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Layanan di katalog (misalnya Keuangan). Memuat satu atau lebih aplikasi.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $icon
 * @property string|null $short_description
 * @property string|null $description
 * @property string|null $contact_name
 * @property string|null $contact_phone
 * @property string|null $service_hours
 * @property string|null $guide_url
 * @property bool $requires_login
 * @property NetworkScope $network_scope
 * @property array<array-key, string>|null $allowed_roles
 * @property array<array-key, int|string>|null $allowed_units
 * @property int|null $owner_unit_id
 * @property bool $is_featured
 * @property bool $is_active
 * @property int $sort_order
 */
#[Fillable([
    'name', 'slug', 'icon', 'short_description', 'description', 'contact_name', 'contact_phone',
    'service_hours', 'guide_url', 'requires_login', 'network_scope', 'allowed_roles', 'allowed_units',
    'owner_unit_id', 'is_featured', 'is_active', 'sort_order',
])]
#[UseFactory(ServiceFactory::class)]
#[UsePolicy(ServicePolicy::class)]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, HasPublicId, LogsActivity, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_login' => 'boolean',
            'network_scope' => NetworkScope::class,
            'allowed_roles' => 'array',
            'allowed_units' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Announcement, $this>
     */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class);
    }

    /**
     * Operator layanan yang ditugaskan.
     *
     * @return BelongsToMany<User, $this>
     */
    public function operators(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('created_at');
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function ownerUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'owner_unit_id');
    }

    /**
     * @return MorphToMany<Tag, $this>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->orderBy('name');
    }

    /**
     * Layanan yang ditugaskan kepada operator tertentu.
     *
     * @param  Builder<Service>  $query
     */
    public function scopeAssignedTo(Builder $query, User $user): void
    {
        $query->whereHas('operators', fn (Builder $q) => $q->whereKey($user->getKey()));
    }

    public function isOperatedBy(User $user): bool
    {
        return $this->operators()->whereKey($user->getKey())->exists();
    }

    public function accessRules(): AccessRules
    {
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
            ->useLogName('service')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
