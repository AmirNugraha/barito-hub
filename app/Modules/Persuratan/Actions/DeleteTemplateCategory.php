<?php

namespace App\Modules\Persuratan\Actions;

use App\Modules\Persuratan\Models\TemplateCategory;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus kategori template yang belum berisi template.
 */
final class DeleteTemplateCategory
{
    public function __construct(
        private readonly EventRecorder $events,
    ) {}

    public function __invoke(User $actor, TemplateCategory $category): void
    {
        Gate::forUser($actor)->authorize('delete', $category);

        $category->delete();

        $this->events->record('surat.reference.deleted', 'persuratan', EventOutcome::Success, $category, $actor, [
            'kind' => 'template_category',
        ]);
    }
}
