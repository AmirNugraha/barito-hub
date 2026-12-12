<?php

namespace App\Shared\Support;

use App\Shared\Models\Unit;

/**
 * Nama unit menurut urutan tampil, untuk menyusun baris laporan lintas modul.
 */
final class UnitDirectory
{
    /**
     * @return array<int, string> id => nama, urut sort_order lalu nama
     */
    public function names(): array
    {
        /** @var array<int, string> */
        return Unit::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string> id => nama untuk unit yang diminta, tetap dalam urutan tampil
     */
    public function only(array $ids): array
    {
        return array_intersect_key($this->names(), array_flip($ids));
    }
}
