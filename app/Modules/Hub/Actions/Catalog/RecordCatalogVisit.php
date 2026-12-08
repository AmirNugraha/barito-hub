<?php

namespace App\Modules\Hub\Actions\Catalog;

use App\Modules\Hub\Catalog\VisitSource;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;

/**
 * Mencatat kunjungan katalog (beranda atau halaman layanan) beserta sumbernya.
 */
final class RecordCatalogVisit
{
    public function __construct(
        private readonly EventRecorder $events,
        private readonly VisitSource $source,
    ) {}

    public function home(): void
    {
        $this->events->record('catalog.viewed', 'hub', EventOutcome::Success, metadata: [
            'source' => $this->source->current()->value,
        ]);
    }

    public function service(string $slug): void
    {
        $this->events->record('service.viewed', 'hub', EventOutcome::Success, metadata: [
            'service' => $slug,
            'source' => $this->source->current()->value,
        ]);
    }
}
