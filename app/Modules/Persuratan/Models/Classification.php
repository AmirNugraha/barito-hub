<?php

namespace App\Modules\Persuratan\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kode klasifikasi arsip Lampiran II Permenhut 4/2026.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int|null $parent_id
 * @property int $level
 * @property bool $is_active
 * @property-read Classification|null $parent
 */
#[Table('surat_classifications')]
#[Fillable(['code', 'name', 'parent_id', 'level', 'is_active'])]
class Classification extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['level' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<Classification, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Classification, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
