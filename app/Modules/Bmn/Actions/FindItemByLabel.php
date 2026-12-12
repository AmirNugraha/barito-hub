<?php

namespace App\Modules\Bmn\Actions;

use App\Modules\Bmn\Models\Item;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Mencari barang dari kode inventaris di label QR (BMN-00042). Kode yang
 * tidak dikenal atau barang yang sudah dihapus menghasilkan 404. Mengembalikan
 * public_id (ULID) untuk URL detail barang di panel (ADR 0011).
 */
final class FindItemByLabel
{
    public function __invoke(User $user, string $code): string
    {
        $item = Item::query()->where('inventory_code', mb_strtoupper(trim($code)))->first();

        if ($item === null) {
            throw new NotFoundHttpException;
        }

        Gate::forUser($user)->authorize('view', $item);

        return $item->public_id;
    }
}
