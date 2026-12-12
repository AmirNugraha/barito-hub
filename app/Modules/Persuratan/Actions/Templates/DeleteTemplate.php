<?php

namespace App\Modules\Persuratan\Actions\Templates;

use App\Modules\Persuratan\Models\Template;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus template dari pustaka (soft delete). Versi dan berkasnya tetap
 * disimpan sebagai riwayat.
 */
final class DeleteTemplate
{
    public function __construct(
        private readonly EventRecorder $events,
    ) {}

    public function __invoke(User $actor, Template $template): void
    {
        Gate::forUser($actor)->authorize('delete', $template);

        $template->delete();

        $this->events->record('surat.template.deleted', 'persuratan', EventOutcome::Success, $template, $actor);
    }
}
