<?php

namespace App\Modules\Bmn\Policies;

use App\Modules\Bmn\Models\Item;
use App\Shared\Models\User;

/**
 * Operator BMN aktif mengelola barang, peminjaman, pemindahan, dan perbaikan.
 * Hak lihat pegawai (barang dan pinjamannya sendiri) dibangun bersama panel /bmn (S7).
 */
final class BmnPolicy
{
    public function create(User $user): bool
    {
        return $user->isBmnOperator();
    }

    public function borrow(User $user, Item $item): bool
    {
        return $user->isBmnOperator();
    }

    public function returnLoan(User $user, Item $item): bool
    {
        return $user->isBmnOperator();
    }

    public function move(User $user, Item $item): bool
    {
        return $user->isBmnOperator();
    }

    public function repair(User $user, Item $item): bool
    {
        return $user->isBmnOperator();
    }
}
