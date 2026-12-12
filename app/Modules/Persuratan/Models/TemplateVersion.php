<?php

namespace App\Modules\Persuratan\Models;

use App\Modules\Persuratan\Policies\TemplatePolicy;
use App\Shared\Models\Concerns\HasPublicId;
use App\Shared\Models\StoredFile;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu versi berkas DOCX sebuah template. Versi lama disimpan sebagai riwayat.
 *
 * @property int $id
 * @property int $template_id
 * @property int $version
 * @property string $file_id
 * @property string|null $notes
 * @property int|null $uploaded_by
 * @property Carbon|null $created_at
 * @property-read Template $template
 * @property-read StoredFile $file
 */
#[Table('surat_template_versions')]
#[Fillable(['template_id', 'version', 'file_id', 'notes', 'uploaded_by'])]
#[UsePolicy(TemplatePolicy::class)]
class TemplateVersion extends Model
{
    use HasPublicId;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    /**
     * @return BelongsTo<Template, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class, 'template_id');
    }

    /**
     * @return BelongsTo<StoredFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'file_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
