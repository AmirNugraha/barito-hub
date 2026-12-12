<?php

namespace App\Modules\Persuratan\Policies;

use App\Modules\Persuratan\Models\OutgoingLetter;
use App\Shared\Models\User;

/**
 * Hanya Operator Persuratan aktif yang menerbitkan dan membatalkan nomor.
 * Administrator tidak otomatis boleh: hub satu-satunya penerbit nomor dan
 * setiap nomor harus punya operator yang bertanggung jawab.
 */
final class LetterNumberPolicy
{
    public function issue(User $user): bool
    {
        return $user->isLetterOperator();
    }

    public function cancel(User $user, OutgoingLetter $letter): bool
    {
        return $user->isLetterOperator();
    }
}
