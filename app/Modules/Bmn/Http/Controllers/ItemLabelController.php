<?php

namespace App\Modules\Bmn\Http\Controllers;

use App\Modules\Bmn\Actions\BuildItemLabels;
use App\Modules\Bmn\Actions\FindItemByLabel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * GET /bmn/barang/{kode}: tujuan label QR; setelah login diteruskan ke detail barang.
 * GET /bmn/label/cetak?items={ulid},{ulid}: halaman cetak label (Operator BMN).
 */
final class ItemLabelController
{
    public function open(Request $request, string $code, FindItemByLabel $find): RedirectResponse
    {
        return redirect()->route('filament.bmn.resources.items.view', ['record' => $find($request->user(), $code)]);
    }

    public function print(Request $request, BuildItemLabels $build): View
    {
        $ids = array_map('trim', explode(',', (string) $request->query('items', '')));

        return view('bmn::labels', ['labels' => $build($request->user(), $ids)]);
    }
}
