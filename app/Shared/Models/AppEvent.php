<?php

namespace App\Shared\Models;

use App\Shared\Enums\EventOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Satu baris catatan kejadian. Hanya ditambah: aplikasi tidak boleh mengubah
 * atau menghapus baris di tabel app_events.
 *
 * @property int $id
 * @property Carbon $occurred_at
 * @property string $event_type
 * @property string $module
 * @property EventOutcome $outcome
 * @property int|null $actor_id
 * @property string|null $actor_role
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property string|null $ip_hash
 * @property string|null $request_id
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 */
class AppEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'outcome' => EventOutcome::class,
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('app_events hanya boleh ditambah, tidak boleh diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('app_events hanya boleh ditambah, tidak boleh dihapus.');
        });
    }
}
