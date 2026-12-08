<?php

namespace App\Modules\Hub\Http\Controllers;

use App\Modules\Hub\Actions\Catalog\OpenApplication;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * /go/{slug}: tombol Buka. Pemeriksaan akses penuh dibangun di S2.
 */
final class GoController
{
    public function __invoke(string $slug, OpenApplication $open): RedirectResponse|Response
    {
        $decision = $open($slug);

        if ($decision->allowed()) {
            return redirect()->away((string) $decision->redirectUrl);
        }

        return response()->view('hub::go-pending', ['decision' => $decision], 403);
    }
}
