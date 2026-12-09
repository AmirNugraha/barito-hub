<?php

namespace App\Modules\Hub\Http;

use Illuminate\Http\RedirectResponse;

/**
 * Alasan penolakan yang dibawa ke /akses-ditolak lewat flash sesi, sehingga
 * alamat halaman tetap bersih dan alasan tidak bisa dipalsukan dari URL.
 */
final class DeniedNotice
{
    public const SESSION_KEY = 'hub.denied';

    /**
     * @param  string  $reason  kunci di lang/id/access.php, misalnya results.outside_office
     */
    public static function redirect(string $reason, ?string $serviceName = null, ?string $serviceSlug = null): RedirectResponse
    {
        return redirect()->route('access.denied')->with(self::SESSION_KEY, [
            'reason' => $reason,
            'service' => $serviceName,
            'service_slug' => $serviceSlug,
        ]);
    }
}
