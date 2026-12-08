<?php

namespace App\Modules\Hub\Actions\Services;

use App\Modules\Hub\Models\Service;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menetapkan operator layanan. Hanya pengguna aktif ber-role operator_layanan
 * yang boleh ditugaskan.
 */
final class AssignServiceOperators
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @param  array<int, int|string>  $userIds
     */
    public function __invoke(User $actor, Service $service, array $userIds): void
    {
        Gate::forUser($actor)->authorize('manageOperators', $service);

        $userIds = array_values(array_unique(array_map(intval(...), $userIds)));

        $eligible = User::query()
            ->whereKey($userIds)
            ->where('is_active', true)
            ->role(User::ROLE_SERVICE_OPERATOR)
            ->pluck('id')
            ->all();

        if (count($eligible) !== count($userIds)) {
            throw ValidationException::withMessages([
                'operator_ids' => __('hub.services.errors.operator_role_required'),
            ]);
        }

        // Hanya pasang dan lepas yang berubah agar tanggal penugasan lama tetap.
        $current = $service->operators()->pluck('users.id')->map(intval(...))->all();
        $attached = array_values(array_diff($userIds, $current));
        $detached = array_values(array_diff($current, $userIds));

        if ($attached === [] && $detached === []) {
            return;
        }

        DB::transaction(function () use ($service, $attached, $detached): void {
            $service->operators()->detach($detached);
            $service->operators()->attach($attached, ['created_at' => now()]);
        });

        $this->events->record('service.operators_changed', 'hub', EventOutcome::Success, $service, $actor, [
            'attached' => $attached,
            'detached' => $detached,
        ]);
    }
}
