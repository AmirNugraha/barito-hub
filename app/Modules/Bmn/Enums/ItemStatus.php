<?php

namespace App\Modules\Bmn\Enums;

/**
 * Status barang. Diubah hanya lewat Action (pinjam, kembali, perbaikan).
 */
enum ItemStatus: string
{
    case Available = 'tersedia';
    case Borrowed = 'dipinjam';
    case UnderRepair = 'diperbaiki';
    case Inactive = 'tidak_aktif';

    public function label(): string
    {
        return __('bmn.status.'.$this->value);
    }
}
