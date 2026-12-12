<?php

namespace App\Modules\Persuratan\Models;

use App\Modules\Persuratan\Enums\LetterChannel;
use App\Modules\Persuratan\Enums\LetterStatus;
use App\Modules\Persuratan\Policies\LetterNumberPolicy;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Satu nomor di register surat keluar. Baris tidak pernah dihapus; nomor yang
 * dibatalkan tetap tercatat beserta alasannya.
 *
 * @property int $id
 * @property string $full_number
 * @property int $sequence
 * @property int $year
 * @property int $document_type_id
 * @property int $format_id
 * @property int $classification_id
 * @property int $unit_id
 * @property int $operator_id
 * @property Carbon $letter_date
 * @property string $subject
 * @property string $recipient
 * @property string $signatory
 * @property LetterChannel $channel
 * @property string|null $srikandi_ref
 * @property LetterStatus $status
 * @property string|null $cancel_reason
 * @property int|null $cancelled_by
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property-read DocumentType $documentType
 * @property-read Classification $classification
 * @property-read Unit $unit
 * @property-read User $operator
 */
#[Table('surat_outgoing')]
#[UsePolicy(LetterNumberPolicy::class)]
#[Fillable([
    'full_number', 'sequence', 'year', 'document_type_id', 'format_id', 'classification_id', 'unit_id', 'operator_id',
    'letter_date', 'subject', 'recipient', 'signatory', 'channel', 'srikandi_ref',
    'status', 'cancel_reason', 'cancelled_by', 'cancelled_at',
])]
class OutgoingLetter extends Model
{
    use LogsActivity;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'year' => 'integer',
            'letter_date' => 'date',
            'channel' => LetterChannel::class,
            'status' => LetterStatus::class,
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Nomor di register tidak boleh dihapus; batalkan nomornya.'));
    }

    public function isCancelled(): bool
    {
        return $this->status === LetterStatus::Cancelled;
    }

    /**
     * @return BelongsTo<DocumentType, $this>
     */
    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id');
    }

    /**
     * @return BelongsTo<Classification, $this>
     */
    public function classification(): BelongsTo
    {
        return $this->belongsTo(Classification::class, 'classification_id');
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('persuratan')
            ->logOnly(['status', 'cancel_reason'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
