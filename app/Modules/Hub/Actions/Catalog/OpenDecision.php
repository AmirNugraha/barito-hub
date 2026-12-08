<?php

namespace App\Modules\Hub\Actions\Catalog;

/**
 * Hasil tombol Buka. $redirectUrl hanya terisi bila pengguna boleh langsung
 * diteruskan ke aplikasi.
 */
final readonly class OpenDecision
{
    public function __construct(
        public string $applicationName,
        public string $serviceName,
        public string $serviceSlug,
        public ?string $redirectUrl,
        public string $reason,
    ) {}

    public function allowed(): bool
    {
        return $this->redirectUrl !== null;
    }
}
