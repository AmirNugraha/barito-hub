<?php

namespace App\Modules\Hub\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Audit login (berhasil dan ditolak). Email disimpan tersamar beserta HMAC-nya.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string|null $email_masked
 * @property string|null $email_hash
 * @property bool $success
 * @property string|null $reason
 * @property string $method
 * @property string|null $ip_hash
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'email_masked', 'email_hash', 'success', 'reason', 'method', 'ip_hash', 'created_at'])]
class LoginLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'success' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
