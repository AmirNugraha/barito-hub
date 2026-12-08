<?php

namespace App\Modules\Hub\Actions\Users;

use App\Modules\Hub\Data\UserData;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mendaftarkan pegawai. Hanya email terdaftar yang nanti bisa login Google (S2).
 */
final class CreateUser
{
    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(User $actor, UserData $data): User
    {
        Gate::forUser($actor)->authorize('create', User::class);

        $roles = RoleList::validated($data->roles);

        $user = DB::transaction(function () use ($data, $roles): User {
            $user = User::query()->create($data->toAttributes());
            $user->syncRoles($roles);

            return $user;
        });

        $this->events->record('user.created', 'hub', EventOutcome::Success, $user, $actor, [
            'unit_id' => $user->unit_id,
        ]);

        if ($roles !== []) {
            $this->events->record('role.changed', 'hub', EventOutcome::Success, $user, $actor, [
                'before' => [],
                'after' => $roles,
            ]);
        }

        return $user;
    }
}
