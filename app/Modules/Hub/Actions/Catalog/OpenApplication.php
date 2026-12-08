<?php

namespace App\Modules\Hub\Actions\Catalog;

use App\Modules\Hub\Catalog\VisitSource;
use App\Modules\Hub\Models\Application;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use Illuminate\Database\Eloquent\Builder;

/**
 * Placeholder /go/{slug} untuk S1 (ADR 0002). Hanya aplikasi yang sepenuhnya
 * publik (tanpa login, dari mana saja, tanpa batas peran atau unit) yang
 * langsung diteruskan. Aplikasi lain menunggu rangkaian AccessRule di S2 dan
 * URL-nya tidak dibuka. Setiap permintaan dicatat beserta sumbernya.
 */
final class OpenApplication
{
    public const REASON_PUBLIC = 'public';

    public const REASON_PENDING = 'access_check_pending';

    public function __construct(
        private readonly EventRecorder $events,
        private readonly VisitSource $source,
    ) {}

    public function __invoke(string $slug): OpenDecision
    {
        $application = Application::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('service', fn (Builder $q) => $q->where('is_active', true)->whereNull('deleted_at'))
            ->with('service')
            ->firstOrFail();

        $public = $application->effectiveAccess()->isPublic();
        $reason = $public ? self::REASON_PUBLIC : self::REASON_PENDING;

        $this->events->record(
            'application.open_requested',
            'hub',
            $public ? EventOutcome::Success : EventOutcome::Denied,
            $application,
            metadata: [
                'service' => $application->service->slug,
                'source' => $this->source->current()->value,
                'reason' => $reason,
            ],
        );

        return new OpenDecision(
            applicationName: $application->name,
            serviceName: $application->service->name,
            serviceSlug: $application->service->slug,
            redirectUrl: $public ? $this->absolute($application->url) : null,
            reason: $reason,
        );
    }

    private function absolute(string $url): string
    {
        return str_starts_with($url, '/') ? url($url) : $url;
    }
}
