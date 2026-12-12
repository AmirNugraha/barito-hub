<?php

namespace App\Shared\Models;

use App\Shared\Enums\FileCategory;
use App\Shared\Enums\FileClassification;
use App\Shared\Policies\StoredFilePolicy;
use App\Shared\Support\SignedLink;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Metadata satu berkas unggahan. Isi berkas dibaca dan ditulis hanya lewat
 * kontrak FileStorage.
 *
 * @property string $id
 * @property FileCategory $category
 * @property FileClassification $classification
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime
 * @property string $extension
 * @property int $size
 * @property string $sha256
 * @property int|null $owner_id
 * @property string|null $fileable_type
 * @property int|null $fileable_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[UsePolicy(StoredFilePolicy::class)]
class StoredFile extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => FileCategory::class,
            'classification' => FileClassification::class,
            'size' => 'integer',
        ];
    }

    public function url(): string
    {
        return SignedLink::route('files.show', ['file' => $this->id]);
    }

    public function isSvg(): bool
    {
        return $this->extension === 'svg';
    }
}
