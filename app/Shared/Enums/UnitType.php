<?php

namespace App\Shared\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Jenis unit kerja. Nilai mengikuti dokumen rancangan (Model data, tabel units).
 */
enum UnitType: string implements HasLabel
{
    case Leadership = 'pimpinan';
    case Subdivision = 'subbagian';
    case Section = 'seksi';
    case FunctionalGroup = 'kelompok_fungsional';

    public function getLabel(): string
    {
        return __('hub.unit_types.'.$this->value);
    }
}
