<?php

namespace App\Modules\Hub\Actions\Proposals;

use App\Modules\Hub\Enums\ProposalStatus;
use App\Modules\Hub\Models\ServiceProposal;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Administrator menerima atau menolak usulan layanan. Penolakan wajib
 * disertai catatan agar pengusul tahu alasannya. Layanan baru tetap dibuat
 * terpisah di menu Layanan; usulan hanya mencatat keputusan.
 */
final class ReviewServiceProposal
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $admin, ServiceProposal $proposal, string $status, ?string $note): ServiceProposal
    {
        Gate::forUser($admin)->authorize('review', $proposal);

        $note = $note === null || trim($note) === '' ? null : trim($note);

        Validator::make(['status' => $status, 'review_note' => $note], [
            'status' => ['required', Rule::in([ProposalStatus::Accepted->value, ProposalStatus::Rejected->value])],
            'review_note' => ['nullable', 'string', 'max:1000', Rule::requiredIf($status === ProposalStatus::Rejected->value)],
        ], [], __('proposals.attributes'))->validate();

        $reviewed = DB::transaction(function () use ($admin, $proposal, $status, $note): ServiceProposal {
            /** @var ServiceProposal $locked */
            $locked = ServiceProposal::query()->lockForUpdate()->findOrFail($proposal->id);

            if (! $locked->isPending()) {
                throw ValidationException::withMessages(['status' => __('proposals.errors.already_reviewed')]);
            }

            $locked->update([
                'status' => ProposalStatus::from($status),
                'review_note' => $note,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $locked;
        });

        $this->events->record('proposal.reviewed', 'hub', EventOutcome::Success, $reviewed, $admin, [
            'status' => $reviewed->status->value,
        ]);

        return $reviewed;
    }
}
