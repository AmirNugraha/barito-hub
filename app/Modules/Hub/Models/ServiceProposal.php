<?php

namespace App\Modules\Hub\Models;

use App\Modules\Hub\Enums\ProposalStatus;
use App\Modules\Hub\Policies\ServiceProposalPolicy;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Usulan layanan baru dari pegawai atau seksi (F16). Unit diambil dari akun
 * pengusul saat dikirim; administrator menerima atau menolak dengan catatan.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $unit_id
 * @property string $title
 * @property string $description
 * @property string|null $reference_url
 * @property ProposalStatus $status
 * @property string|null $review_note
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $created_at
 * @property-read User $user
 * @property-read Unit|null $unit
 * @property-read User|null $reviewer
 */
#[Table('service_proposals')]
#[UsePolicy(ServiceProposalPolicy::class)]
#[Fillable(['user_id', 'unit_id', 'title', 'description', 'reference_url', 'status', 'review_note', 'reviewed_by', 'reviewed_at'])]
class ServiceProposal extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProposalStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === ProposalStatus::Submitted;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
