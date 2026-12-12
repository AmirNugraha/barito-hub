<?php

namespace App\Modules\Hub\Models;

use App\Modules\Hub\Policies\MonthlyReportPolicy;
use App\Shared\Data\ReportPeriod;
use App\Shared\Models\Concerns\HasPublicId;
use App\Shared\Models\StoredFile;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu berkas laporan bulanan: rekap balai (unit_id null) atau satu unit.
 *
 * @property int $id
 * @property Carbon $period
 * @property int|null $unit_id
 * @property string $scope_key
 * @property string $stored_file_id
 * @property Carbon $generated_at
 * @property int|null $generated_by
 * @property-read Unit|null $unit
 * @property-read StoredFile|null $file berkas yang sudah dihapus (soft delete) terbaca null
 * @property-read User|null $generator
 */
#[Table('monthly_reports')]
#[Fillable(['period', 'unit_id', 'scope_key', 'stored_file_id', 'generated_at', 'generated_by'])]
#[UsePolicy(MonthlyReportPolicy::class)]
class MonthlyReport extends Model
{
    use HasPublicId;

    public const SCOPE_ALL = 'all';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'generated_at' => 'datetime',
        ];
    }

    public static function scopeKeyFor(?int $unitId): string
    {
        return $unitId === null ? self::SCOPE_ALL : 'unit-'.$unitId;
    }

    public function isOverall(): bool
    {
        return $this->unit_id === null;
    }

    public function reportPeriod(): ReportPeriod
    {
        return new ReportPeriod($this->period->year, $this->period->month);
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<StoredFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'stored_file_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
