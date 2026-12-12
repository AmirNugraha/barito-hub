<?php

namespace App\Modules\Persuratan\Actions\Templates;

use App\Modules\Persuratan\Models\Template;
use App\Modules\Persuratan\Models\TemplateVersion;
use App\Shared\Actions\Files\StreamStoredFile;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Unduh template (AC09): versi aktif untuk semua pegawai aktif, versi
 * tertentu hanya untuk Operator Persuratan (TemplatePolicy).
 */
final class DownloadTemplate
{
    public function __construct(
        private readonly StreamStoredFile $stream,
        private readonly EventRecorder $events,
    ) {}

    public function current(User $user, string $publicId): StreamedResponse
    {
        $template = Template::query()->with('currentVersion.file')->wherePublicId($publicId)->first();

        if ($template === null) {
            throw new NotFoundHttpException;
        }

        Gate::forUser($user)->authorize('download', $template);

        $version = $template->currentVersion;

        if ($version === null) {
            throw new NotFoundHttpException;
        }

        return $this->send($user, $version);
    }

    public function version(User $user, string $publicId): StreamedResponse
    {
        $version = TemplateVersion::query()->with(['template' => fn ($query) => $query->withTrashed(), 'file'])->wherePublicId($publicId)->first();

        if ($version === null) {
            throw new NotFoundHttpException;
        }

        Gate::forUser($user)->authorize('downloadVersion', $version);

        return $this->send($user, $version);
    }

    private function send(User $user, TemplateVersion $version): StreamedResponse
    {
        $file = $version->file;

        $this->events->record('surat.template.downloaded', 'persuratan', EventOutcome::Success, $version, $user, [
            'template_id' => $version->template_id,
            'version' => $version->version,
        ]);

        return ($this->stream)($file);
    }
}
