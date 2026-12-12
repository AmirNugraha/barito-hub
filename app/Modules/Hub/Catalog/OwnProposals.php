<?php

namespace App\Modules\Hub\Catalog;

use App\Modules\Hub\Models\ServiceProposal;
use App\Shared\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Sisi baca halaman /usulan-layanan: izin mengirim dan daftar usulan
 * milik pegawai itu sendiri (tidak pernah usulan orang lain).
 */
final class OwnProposals
{
    public const LIMIT = 20;

    public function canSubmit(User $user): bool
    {
        return Gate::forUser($user)->allows('create', ServiceProposal::class);
    }

    /**
     * @return Collection<int, ServiceProposal>
     */
    public function recentFor(User $user): Collection
    {
        return ServiceProposal::query()
            ->where('user_id', $user->id)
            ->latest()
            ->latest('id')
            ->limit(self::LIMIT)
            ->get();
    }
}
