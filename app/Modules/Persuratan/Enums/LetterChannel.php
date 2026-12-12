<?php

namespace App\Modules\Persuratan\Enums;

/**
 * Jalur naskah: dibuat dan dikirim lewat SRIKANDI, atau naskah lain yang
 * tidak terdata di SRIKANDI. Keduanya dinomori dari register yang sama.
 */
enum LetterChannel: string
{
    case Srikandi = 'srikandi';
    case NonSrikandi = 'non_srikandi';

    public function label(): string
    {
        return __('persuratan.channel.'.$this->value);
    }
}
