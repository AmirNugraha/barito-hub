<?php

namespace App\Modules\Bmn\Policies;

use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Kategori dan lokasi barang: dikelola Operator BMN. Tidak dihapus karena
 * dirujuk barang dan riwayat lokasi; cukup dinonaktifkan.
 */
final class MasterDataPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isBmnOperator();
    }

    public function view(User $user, Model $model): bool
    {
        return $user->isBmnOperator();
    }

    public function create(User $user): bool
    {
        return $user->isBmnOperator();
    }

    public function update(User $user, Model $model): bool
    {
        return $user->isBmnOperator();
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
