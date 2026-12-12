<?php

namespace App\Modules\Persuratan\Actions\Templates;

use App\Modules\Persuratan\Models\TemplateVersion;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menjadikan satu versi lama sebagai versi aktif lagi (misalnya versi baru
 * ternyata keliru).
 */
final class ActivateTemplateVersion
{
    public function __construct(
        private readonly EventRecorder $events,
    ) {}

    public function __invoke(User $actor, TemplateVersion $version): TemplateVersion
    {
        $template = $version->template;
        Gate::forUser($actor)->authorize('update', $template);

        $template->update(['current_version_id' => $version->id]);

        $this->events->record('surat.template.version_activated', 'persuratan', EventOutcome::Success, $version, $actor, [
            'template_id' => $template->id,
            'version' => $version->version,
        ]);

        return $version;
    }
}
