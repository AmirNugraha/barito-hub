<?php

namespace App\Modules\Persuratan\Models;

use App\Modules\Persuratan\Policies\ReferenceDataPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Pola nomor, misalnya {jenis}.{urut}/{klasifikasi}/{unit}/{bulan_romawi}/{tahun}.
 * Placeholder yang dikenal ada di LetterNumberFormatter.
 *
 * @property int $id
 * @property string $name
 * @property string $pattern
 * @property string $reset_period
 * @property bool $is_default
 * @property bool $is_active
 */
#[Table('surat_number_formats')]
#[Fillable(['name', 'pattern', 'reset_period', 'is_default', 'is_active'])]
#[UsePolicy(ReferenceDataPolicy::class)]
class NumberFormat extends Model
{
    use LogsActivity;

    public const RESET_YEARLY = 'yearly';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('persuratan')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
