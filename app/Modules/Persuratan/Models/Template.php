<?php

namespace App\Modules\Persuratan\Models;

use App\Modules\Persuratan\Policies\TemplatePolicy;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Template surat. Pegawai hanya melihat versi yang ditunjuk current_version_id.
 *
 * @property int $id
 * @property int $category_id
 * @property string $title
 * @property string|null $description
 * @property bool $is_active
 * @property int|null $current_version_id
 * @property-read TemplateCategory $category
 * @property-read TemplateVersion|null $currentVersion
 */
#[Table('surat_templates')]
#[Fillable(['category_id', 'title', 'description', 'is_active', 'current_version_id'])]
#[UsePolicy(TemplatePolicy::class)]
class Template extends Model
{
    use HasPublicId, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<TemplateCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TemplateCategory::class, 'category_id');
    }

    /**
     * @return HasMany<TemplateVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(TemplateVersion::class, 'template_id');
    }

    /**
     * @return BelongsTo<TemplateVersion, $this>
     */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(TemplateVersion::class, 'current_version_id');
    }
}
