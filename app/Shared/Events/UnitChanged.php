<?php

namespace App\Shared\Events;

use App\Shared\Models\Unit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dipicu saat unit kerja dibuat, diubah, atau dihapus.
 */
final class UnitChanged
{
    use Dispatchable;

    /**
     * @param  'created'|'updated'|'deleted'  $action
     * @param  list<string>  $changedFields  Nama kolom yang berubah (tanpa nilai).
     */
    public function __construct(
        public readonly Unit $unit,
        public readonly string $action,
        public readonly array $changedFields = [],
    ) {}
}
