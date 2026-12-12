<?php

namespace App\Modules\Bmn\Enums;

/**
 * Kondisi barang.
 */
enum ItemCondition: string
{
    case Good = 'baik';
    case MinorDamage = 'rusak_ringan';
    case MajorDamage = 'rusak_berat';

    public function label(): string
    {
        return __('bmn.condition.'.$this->value);
    }
}
