<?php

namespace App\Modules\Persuratan\Actions;

use App\Modules\Persuratan\Enums\LetterStatus;
use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan nomor. Counter tidak diubah, sehingga nomor batal tidak pernah
 * dipakai ulang dan tetap tampil di register beserta alasannya (AC09).
 */
final class CancelLetterNumber
{
    public const REASON_MIN = 10;

    public const REASON_MAX = 500;

    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $actor, OutgoingLetter $letter, string $reason): OutgoingLetter
    {
        Gate::forUser($actor)->authorize('cancel', $letter);

        $reason = trim($reason);
        Validator::make(
            ['cancel_reason' => $reason],
            ['cancel_reason' => ['required', 'string', 'min:'.self::REASON_MIN, 'max:'.self::REASON_MAX]],
            [],
            __('persuratan.attributes'),
        )->validate();

        $cancelled = DB::transaction(function () use ($actor, $letter, $reason): OutgoingLetter {
            /** @var OutgoingLetter $locked */
            $locked = OutgoingLetter::query()->lockForUpdate()->findOrFail($letter->id);

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['cancel_reason' => __('persuratan.errors.already_cancelled')]);
            }

            $locked->update([
                'status' => LetterStatus::Cancelled,
                'cancel_reason' => $reason,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
            ]);

            return $locked;
        });

        $this->events->record('surat.number.cancelled', 'persuratan', EventOutcome::Success, $cancelled, $actor, [
            'full_number' => $cancelled->full_number,
            'document_type_id' => $cancelled->document_type_id,
        ]);

        return $cancelled;
    }
}
