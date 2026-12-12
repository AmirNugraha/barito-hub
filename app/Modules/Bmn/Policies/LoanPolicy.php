<?php

namespace App\Modules\Bmn\Policies;

use App\Modules\Bmn\Models\Loan;
use App\Shared\Models\User;

/**
 * Peminjaman: operator melihat semua; pegawai hanya pinjamannya sendiri.
 * Pinjaman dibuat dan ditutup lewat Action BorrowItem dan ReturnItem
 * (BmnPolicy::borrow dan returnLoan), tidak lewat formulir CRUD.
 */
final class LoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Loan $loan): bool
    {
        return $user->isBmnOperator() || ($user->is_active && $loan->borrower_id === $user->id);
    }

    public function viewAll(User $user): bool
    {
        return $user->isBmnOperator();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Loan $loan): bool
    {
        return false;
    }

    public function delete(User $user, Loan $loan): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
