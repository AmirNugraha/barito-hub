<?php

namespace App\Modules\Persuratan\Actions\Templates;

use App\Modules\Persuratan\Data\TemplateData;
use App\Modules\Persuratan\Models\Template;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mengubah data template (judul, kategori, deskripsi, aktif).
 */
final class UpdateTemplate
{
    public function __construct(
        private readonly EventRecorder $events,
    ) {}

    public function __invoke(User $actor, Template $template, TemplateData $data): Template
    {
        Gate::forUser($actor)->authorize('update', $template);

        $template->fill($data->toAttributes());
        $changed = array_keys($template->getDirty());
        $template->save();

        if ($changed !== []) {
            $this->events->record('surat.template.updated', 'persuratan', EventOutcome::Success, $template, $actor, [
                'changed_fields' => $changed,
            ]);
        }

        return $template;
    }
}
