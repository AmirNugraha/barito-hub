<?php

namespace App\Modules\Hub\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Hasil satu cek status aplikasi (F12). Disimpan 30 hari.
 *
 * @property int $id
 * @property int $application_id
 * @property int|null $status_code
 * @property int $response_ms
 * @property bool $is_up
 * @property Carbon $checked_at
 * @property-read Application $application
 */
#[Table('health_checks')]
#[Fillable(['application_id', 'status_code', 'response_ms', 'is_up', 'checked_at'])]
class HealthCheck extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'response_ms' => 'integer',
            'is_up' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class)->withTrashed();
    }
}
