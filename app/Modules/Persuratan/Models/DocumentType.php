<?php

namespace App\Modules\Persuratan\Models;

use App\Modules\Persuratan\Policies\ReferenceDataPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jenis naskah (surat dinas, nota dinas, surat tugas, dan seterusnya) beserta
 * format nomornya. Urutan nomor terpisah per jenis naskah (ADR 0005).
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int $format_id
 * @property bool $is_active
 * @property int $sort_order
 * @property-read NumberFormat $format
 */
#[Table('surat_document_types')]
#[Fillable(['code', 'name', 'format_id', 'is_active', 'sort_order'])]
#[UsePolicy(ReferenceDataPolicy::class)]
class DocumentType extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<NumberFormat, $this>
     */
    public function format(): BelongsTo
    {
        return $this->belongsTo(NumberFormat::class, 'format_id');
    }
}
