<?php

namespace App\Shared\Contracts;

use App\Shared\Enums\EventOutcome;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Pencatat kejadian aplikasi (lapis 1). Semua kejadian penting ditulis lewat
 * kontrak ini; implementasinya hanya boleh menambah catatan.
 */
interface EventRecorder
{
    /**
     * @param  string  $type  Jenis kejadian bertitik, misalnya "auth.login.success".
     * @param  string  $module  Modul asal: hub, persuratan, bmn, shared.
     * @param  Authenticatable|null  $actor  Pelaku; bila null dipakai pengguna yang sedang login.
     * @param  array<string, mixed>  $metadata  Data pendukung tanpa rahasia; kunci sensitif dibuang.
     */
    public function record(
        string $type,
        string $module,
        EventOutcome $outcome,
        ?Model $subject = null,
        ?Authenticatable $actor = null,
        array $metadata = [],
    ): void;
}
