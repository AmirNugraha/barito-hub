<?php

namespace App\Modules\Hub\Actions\Health;

use App\Modules\Hub\Catalog\ApplicationHealth;
use App\Modules\Hub\Models\Application;
use App\Modules\Hub\Models\HealthCheck;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Contracts\HealthChecker;
use App\Shared\Enums\EventOutcome;
use Illuminate\Support\Facades\DB;

/**
 * Cek status semua aplikasi yang ditandai "Cek status" (F12), dijalankan
 * scheduler tiap 5 menit. Aplikasi khusus jaringan kantor dilewati karena
 * tidak terjangkau dari hosting. Hanya perubahan naik/turun yang dicatat ke
 * app_events; setiap hasil disimpan di health_checks selama 30 hari.
 */
final class CheckApplicationHealth
{
    public function __construct(
        private readonly HealthChecker $checker,
        private readonly ApplicationHealth $health,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @return array{checked: int, down: int, changed: int, pruned: int}
     */
    public function __invoke(): array
    {
        $applications = Application::query()
            ->with('service')
            ->where('health_check_enabled', true)
            ->where('is_active', true)
            ->get()
            ->filter(fn (Application $application): bool => $application->service->is_active
                && ! $application->service->trashed()
                && ! $application->effectiveAccess()->isOfficeOnly());

        $checked = $down = $changed = 0;

        foreach ($applications as $application) {
            $result = $this->checker->check($application->url);
            $previous = HealthCheck::query()->where('application_id', $application->id)->latest('checked_at')->latest('id')->value('is_up');

            HealthCheck::query()->create([
                'application_id' => $application->id,
                'status_code' => $result->statusCode,
                'response_ms' => min($result->responseMs, 4_294_967_295),
                'is_up' => $result->isUp,
                'checked_at' => now(),
            ]);

            $checked++;
            $down += $result->isUp ? 0 : 1;

            if ($previous !== null && (bool) $previous !== $result->isUp) {
                $changed++;
                $this->events->record('application.health_changed', 'hub', $result->isUp ? EventOutcome::Success : EventOutcome::Failed, $application, null, [
                    'is_up' => $result->isUp,
                    'status_code' => $result->statusCode,
                ]);
            }
        }

        $pruned = DB::table('health_checks')
            ->where('checked_at', '<', now()->subDays((int) config('hub.health_check.retention_days', 30)))
            ->delete();

        $this->health->flush();

        return ['checked' => $checked, 'down' => $down, 'changed' => $changed, 'pruned' => $pruned];
    }
}
