<?php

namespace App\Modules\Hub\Actions\Catalog;

use App\Modules\Hub\Enums\AccessResult;

/**
 * Hasil tombol Buka. $redirectUrl hanya terisi bila akses diizinkan, sehingga
 * URL aplikasi tidak pernah keluar sebelum pemeriksaan lolos.
 */
final readonly class OpenDecision
{
    public function __construct(
        public AccessResult $result,
        public string $applicationName,
        public string $serviceName,
        public string $serviceSlug,
        public ?string $redirectUrl = null,
    ) {}

    public function allowed(): bool
    {
        return $this->result->allowed() && $this->redirectUrl !== null;
    }
}
