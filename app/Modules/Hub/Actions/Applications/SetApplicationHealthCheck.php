<?php

namespace App\Modules\Hub\Actions\Applications;

use App\Modules\Hub\Catalog\ApplicationHealth;
use App\Modules\Hub\Models\Application;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menandai aplikasi untuk cek status (F12). Bawaannya mati. Aplikasi khusus
 * jaringan kantor tidak bisa ditandai, karena selalu terbaca "tidak
 * terjangkau" dari hosting (rancangan, catatan risiko F12).
 */
final class SetApplicationHealthCheck
{
    public function __construct(
        private readonly ApplicationHealth $health,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @throws ValidationException
     */
    public function __invoke(User $admin, Application $application, bool $enabled): Application
    {
        Gate::forUser($admin)->authorize('manageAccess', $application);

        if ($enabled && $application->effectiveAccess()->isOfficeOnly()) {
            throw ValidationException::withMessages(['health_check_enabled' => __('hub.health.office_only')]);
        }

        if ($application->health_check_enabled === $enabled) {
            return $application;
        }

        $application->update(['health_check_enabled' => $enabled]);
        $this->health->flush();

        $this->events->record('application.health_check_toggled', 'hub', EventOutcome::Success, $application, $admin, [
            'enabled' => $enabled,
        ]);

        return $application;
    }
}
