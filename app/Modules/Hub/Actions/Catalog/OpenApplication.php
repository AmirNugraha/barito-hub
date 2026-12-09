<?php

namespace App\Modules\Hub\Actions\Catalog;

use App\Modules\Hub\Access\AccessContext;
use App\Modules\Hub\Access\CheckServiceAccess;
use App\Modules\Hub\Catalog\VisitSource;
use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Events\ApplicationOpened;
use App\Modules\Hub\Models\Application;
use App\Shared\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Tombol Buka (/go/{slug}). Urutan pemeriksaan (AC03):
 * 1. aplikasi dan layanan aktif (bila tidak: unavailable);
 * 2. rangkaian AccessRule: login, terdaftar, peran, unit, jaringan kantor.
 * Setiap hasil memicu ApplicationOpened yang mencatat click_logs dan app_events.
 */
final class OpenApplication
{
    public function __construct(
        private readonly CheckServiceAccess $check,
        private readonly VisitSource $source,
        private readonly Dispatcher $dispatcher,
    ) {}

    public function __invoke(string $slug, ?Authenticatable $user, ?string $ip): OpenDecision
    {
        $user = $user instanceof User ? $user : null;

        $application = Application::withTrashed()
            ->where('slug', $slug)
            ->with(['service' => fn ($query) => $query->withTrashed()])
            ->firstOrFail();

        $result = $this->isAvailable($application)
            ? ($this->check)(new AccessContext($application->effectiveAccess(), $user, $ip))->result
            : AccessResult::Unavailable;

        $this->dispatcher->dispatch(new ApplicationOpened($application, $user, $this->source->current(), $result));

        return new OpenDecision(
            result: $result,
            applicationName: $application->name,
            serviceName: $application->service->name,
            serviceSlug: $application->service->slug,
            redirectUrl: $result->allowed() ? $this->absolute($application->url) : null,
        );
    }

    private function isAvailable(Application $application): bool
    {
        $service = $application->service;

        return $application->is_active
            && ! $application->trashed()
            && $service->is_active
            && ! $service->trashed();
    }

    private function absolute(string $url): string
    {
        return str_starts_with($url, '/') ? url($url) : $url;
    }
}
