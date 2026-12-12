<?php

namespace App\Modules\Persuratan\Policies;

use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Models\User;

/**
 * Register nomor surat: hanya Operator Persuratan aktif yang melihat,
 * menerbitkan, membatalkan, dan mengekspor. Administrator tidak otomatis
 * boleh: hub satu-satunya penerbit nomor dan setiap nomor harus punya
 * operator yang bertanggung jawab. Pimpinan melihat rekap angka di dashboard
 * pimpinan (ADR 0007).
 */
final class LetterNumberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isLetterOperator();
    }

    public function view(User $user, OutgoingLetter $letter): bool
    {
        return $user->isLetterOperator();
    }

    public function issue(User $user): bool
    {
        return $user->isLetterOperator();
    }

    public function create(User $user): bool
    {
        return $this->issue($user);
    }

    public function update(User $user, OutgoingLetter $letter): bool
    {
        return false;
    }

    public function delete(User $user, OutgoingLetter $letter): bool
    {
        return false;
    }

    public function cancel(User $user, OutgoingLetter $letter): bool
    {
        return $user->isLetterOperator();
    }

    public function export(User $user): bool
    {
        return $user->isLetterOperator();
    }
}
