<?php

namespace App\Modules\Persuratan\Actions\Templates;

use App\Modules\Persuratan\Data\TemplateData;
use App\Modules\Persuratan\Models\Template;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Membuat template baru beserta versi pertamanya dalam satu transaksi:
 * bila berkas ditolak, template (dan catatan kejadiannya) ikut batal.
 */
final class CreateTemplate
{
    public function __construct(
        private readonly UploadTemplateVersion $upload,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $actor, TemplateData $data, UploadedFile $file, ?string $notes = null): Template
    {
        Gate::forUser($actor)->authorize('create', Template::class);

        return DB::transaction(function () use ($actor, $data, $file, $notes): Template {
            $template = Template::query()->create($data->toAttributes());

            $this->events->record('surat.template.created', 'persuratan', EventOutcome::Success, $template, $actor, [
                'category_id' => $template->category_id,
            ]);

            ($this->upload)($actor, $template, $file, $notes);

            return $template->refresh();
        });
    }
}
