<?php

namespace App\Modules\Hub\Livewire;

use App\Modules\Hub\Actions\Proposals\SubmitServiceProposal;
use App\Modules\Hub\Catalog\OwnProposals;
use App\Modules\Hub\Data\ProposalData;
use App\Shared\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * /usulan-layanan (F16): pegawai yang login mengusulkan layanan baru dan
 * memantau status usulannya. Seksi pengusul diambil dari akun.
 */
#[Layout('hub::components.layouts.public')]
final class ProposeService extends Component
{
    public string $title = '';

    public string $description = '';

    public string $reference_url = '';

    public bool $sent = false;

    public function mount(): void
    {
        abort_unless(app(OwnProposals::class)->canSubmit($this->user()), 403);
    }

    public function submit(SubmitServiceProposal $submit): void
    {
        $submit($this->user(), ProposalData::fromInput([
            'title' => $this->title,
            'description' => $this->description,
            'reference_url' => $this->reference_url,
        ]));

        $this->reset(['title', 'description', 'reference_url']);
        $this->sent = true;
    }

    public function render(): View
    {
        $user = $this->user();

        return view('hub::livewire.propose-service', [
            'unitName' => $user->unit?->name,
            'proposals' => app(OwnProposals::class)->recentFor($user),
        ])->title(__('proposals.title').' · '.config('app.name'));
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
