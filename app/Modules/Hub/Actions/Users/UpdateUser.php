<?php

namespace App\Modules\Hub\Actions\Users;

use App\Modules\Hub\Data\UserData;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah data pegawai, unit, peran, dan status aktif. Administrator tidak
 * bisa mencabut peran administrator atau menonaktifkan akunnya sendiri,
 * agar panel tidak terkunci.
 */
final class UpdateUser
{
    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(User $actor, User $user, UserData $data): User
    {
        Gate::forUser($actor)->authorize('update', $user);

        $roles = RoleList::validated($data->roles);

        if ($actor->is($user) && (! $data->isActive || ! in_array(User::ROLE_ADMINISTRATOR, $roles, true))) {
            throw ValidationException::withMessages(['roles' => __('hub.users.errors.self_lockout')]);
        }

        $before = $user->getRoleNames()->sort()->values()->all();

        $changed = DB::transaction(function () use ($user, $data, $roles): array {
            $user->fill($data->toAttributes());
            $changed = array_keys($user->getDirty());
            $user->save();
            $user->syncRoles($roles);

            return $changed;
        });

        $this->events->record('user.updated', 'hub', EventOutcome::Success, $user, $actor, [
            'changed_fields' => $changed,
        ]);

        if ($before !== $roles) {
            $this->events->record('role.changed', 'hub', EventOutcome::Success, $user, $actor, [
                'before' => $before,
                'after' => $roles,
            ]);
        }

        return $user;
    }
}
