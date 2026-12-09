<?php

namespace App\Modules\Hub\Models;

use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Enums\ClickSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Satu klik tombol Buka beserta hasil pemeriksaan akses. Hanya ditambah;
 * dibersihkan oleh hub:prune-logs setelah direkap dan melewati masa simpan.
 *
 * @property int $id
 * @property int $service_id
 * @property int $application_id
 * @property int|null $user_id
 * @property ClickSource $source
 * @property AccessResult $result
 * @property string|null $ip_hash
 * @property Carbon $clicked_at
 */
#[Fillable(['service_id', 'application_id', 'user_id', 'source', 'result', 'ip_hash', 'clicked_at'])]
class ClickLog extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => ClickSource::class,
            'result' => AccessResult::class,
            'clicked_at' => 'datetime',
        ];
    }
}
