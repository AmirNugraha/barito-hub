<?php

namespace App\Modules\Hub\Models;

use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Layanan yang disematkan seorang pegawai di beranda (F16).
 *
 * @property int $id
 * @property int $user_id
 * @property int $service_id
 * @property Carbon|null $created_at
 * @property-read Service $service
 * @property-read User $user
 */
#[Table('service_favorites')]
#[Fillable(['user_id', 'service_id'])]
class ServiceFavorite extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
