<?php

namespace App\Modules\Persuratan\Enums;

/**
 * Status nomor di register. Nomor batal tidak pernah dipakai ulang.
 */
enum LetterStatus: string
{
    case Used = 'terpakai';
    case Cancelled = 'batal';

    public function label(): string
    {
        return __('persuratan.status.'.$this->value);
    }
}
