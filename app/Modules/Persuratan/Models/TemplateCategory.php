<?php

namespace App\Modules\Persuratan\Models;

use App\Modules\Persuratan\Policies\ReferenceDataPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategori pustaka template (nota dinas, surat undangan, dan seterusnya).
 *
 * @property int $id
 * @property string $name
 * @property int $sort_order
 */
#[Table('surat_template_categories')]
#[Fillable(['name', 'sort_order'])]
#[UsePolicy(ReferenceDataPolicy::class)]
class TemplateCategory extends Model
{
    /**
     * @return HasMany<Template, $this>
     */
    public function templates(): HasMany
    {
        return $this->hasMany(Template::class, 'category_id');
    }
}
