<?php

namespace App\Modules\Persuratan\Actions\Templates;

use App\Modules\Persuratan\Models\Template;
use App\Modules\Persuratan\Models\TemplateVersion;
use App\Shared\Actions\Files\StoreUploadedFile;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengunggah versi baru template DOCX dan menjadikannya versi aktif. Berkas
 * diperiksa StoreUploadedFile (ekstensi, MIME dari isi, ukuran) dan disimpan
 * di disk privat; versi lama tetap ada sebagai riwayat (ADR 0005).
 */
final class UploadTemplateVersion
{
    public function __construct(
        private readonly StoreUploadedFile $store,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $actor, Template $template, UploadedFile $upload, ?string $notes = null): TemplateVersion
    {
        Gate::forUser($actor)->authorize('update', $template);

        $notes = $notes === null || trim($notes) === '' ? null : mb_substr(trim($notes), 0, 500);
        $file = ($this->store)($upload, FileCategory::LetterTemplate, $actor);

        $version = DB::transaction(function () use ($actor, $template, $file, $notes): TemplateVersion {
            /** @var Template $locked */
            $locked = Template::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
            $next = (int) TemplateVersion::query()->where('template_id', $locked->id)->max('version') + 1;

            $version = TemplateVersion::query()->create([
                'template_id' => $locked->id,
                'version' => $next,
                'file_id' => $file->id,
                'notes' => $notes,
                'uploaded_by' => $actor->id,
            ]);

            $file->forceFill(['fileable_type' => $version->getMorphClass(), 'fileable_id' => $version->id])->save();
            $locked->update(['current_version_id' => $version->id]);

            return $version;
        });

        $template->refresh();

        $this->events->record('surat.template.version_uploaded', 'persuratan', EventOutcome::Success, $version, $actor, [
            'template_id' => $template->id,
            'version' => $version->version,
            'size' => $file->size,
        ]);

        return $version;
    }
}
