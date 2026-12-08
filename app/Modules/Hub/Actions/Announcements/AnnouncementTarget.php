<?php

namespace App\Modules\Hub\Actions\Announcements;

use App\Modules\Hub\Models\Service;
use App\Shared\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Pengumuman umum hanya untuk administrator; pengumuman layanan butuh hak
 * ubah atas layanan itu.
 */
final class AnnouncementTarget
{
    public static function authorize(User $actor, ?int $serviceId): void
    {
        if ($serviceId === null) {
            if (! $actor->isAdministrator()) {
                throw new AuthorizationException(__('hub.announcements.errors.general_admin_only'));
            }

            return;
        }

        Gate::forUser($actor)->authorize('update', Service::query()->findOrFail($serviceId));
    }
}
