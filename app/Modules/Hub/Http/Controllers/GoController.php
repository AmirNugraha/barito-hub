<?php

namespace App\Modules\Hub\Http\Controllers;

use App\Modules\Hub\Actions\Catalog\OpenApplication;
use App\Modules\Hub\Enums\AccessResult;
use App\Modules\Hub\Http\DeniedNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * /go/{slug}: tombol Buka. Lolos pemeriksaan → 302 ke aplikasi; perlu login →
 * /masuk lalu kembali ke sini; ditolak → /akses-ditolak dengan alasannya.
 */
final class GoController
{
    public function __invoke(Request $request, string $slug, OpenApplication $open): RedirectResponse
    {
        $decision = $open($slug, $request->user(), $request->ip());

        if ($decision->allowed()) {
            return redirect()->away((string) $decision->redirectUrl);
        }

        if ($decision->result === AccessResult::NeedLogin) {
            return redirect()->guest(route('login'));
        }

        return DeniedNotice::redirect('results.'.$decision->result->value, $decision->serviceName, $decision->serviceSlug);
    }
}
