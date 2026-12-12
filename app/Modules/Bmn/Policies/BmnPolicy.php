<?php

namespace App\Modules\Bmn\Policies;

use App\Modules\Bmn\Models\Item;
use App\Shared\Models\User;

/**
 * Barang BMN (AC10). Semua pegawai aktif melihat daftar dan detail barang;
 * Operator BMN aktif mengelola barang, peminjaman, pemindahan, perbaikan,
 * impor, laporan, dan label. Nama peminjam dan riwayat pinjaman hanya untuk
 * operator (data pegawai seminimal mungkin); pegawai melihat pinjamannya
 * sendiri di menu Peminjaman.
 */
final class BmnPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Item $item): bool
    {
        return $user->is_active;
    }

    /**
     * Peminjam, keperluan, riwayat pinjaman, dan perbaikan sebuah barang.
     */
    public function viewCustody(User $user, Item $item): bool
    {
        return $user->isBmnOperator();
    }

    public function create(User $user): bool
    {
        return $user->isBmnOperator();
    }

    public function update(User $user, Item $item): bool
    {
        return $user->isBmnOperator();
    }

    /**
     * Barang tidak dihapus dari panel: riwayatnya dipakai laporan.
     */
    public function delete(User $user, Item $item): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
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

    public function import(User $user): bool
    {
        return $user->isBmnOperator();
    }

    public function export(User $user): bool
    {
        return $user->isBmnOperator();
    }

    public function printLabels(User $user): bool
    {
        return $user->isBmnOperator();
    }
}
