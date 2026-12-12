<?php

namespace App\Modules\Hub\Actions\Proposals;

use App\Modules\Hub\Data\ProposalData;
use App\Modules\Hub\Enums\ProposalStatus;
use App\Modules\Hub\Models\ServiceProposal;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengirim usulan layanan baru (F16). Unit pengusul diambil dari akun,
 * bukan dari formulir. Satu pegawai paling banyak punya beberapa usulan
 * yang belum ditinjau, agar daftar tinjauan tidak dibanjiri.
 */
final class SubmitServiceProposal
{
    public const MAX_PENDING = 5;

    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $user, ProposalData $data): ServiceProposal
    {
        Gate::forUser($user)->authorize('create', ServiceProposal::class);

        $pending = ServiceProposal::query()->where('user_id', $user->id)->where('status', ProposalStatus::Submitted)->count();

        if ($pending >= self::MAX_PENDING) {
            throw ValidationException::withMessages(['title' => __('proposals.errors.too_many', ['max' => self::MAX_PENDING])]);
        }

        $proposal = ServiceProposal::query()->create([
            'user_id' => $user->id,
            'unit_id' => $user->unit_id,
            'title' => $data->title,
            'description' => $data->description,
            'reference_url' => $data->referenceUrl,
            'status' => ProposalStatus::Submitted,
        ]);

        $this->events->record('proposal.submitted', 'hub', EventOutcome::Success, $proposal, $user, [
            'unit_id' => $user->unit_id,
        ]);

        return $proposal;
    }
}
