<?php

namespace App\Modules\Hub\Listeners;

use App\Modules\Hub\Events\ApplicationOpened;
use App\Shared\Contracts\ClickRecorder;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;

/**
 * Mencatat setiap klik Buka ke click_logs (statistik) dan app_events
 * (access.allowed atau access.denied), beserta sumber dan hasilnya (AC03).
 */
final class RecordApplicationClick
{
    public function __construct(
        private readonly ClickRecorder $clicks,
        private readonly EventRecorder $events,
    ) {}

    public function handle(ApplicationOpened $event): void
    {
        $application = $event->application;

        $this->clicks->record(
            $application->service_id,
            $application->id,
            $event->user?->id,
            $event->source->value,
            $event->result->value,
        );

        $this->events->record(
            $event->result->allowed() ? 'access.allowed' : 'access.denied',
            'hub',
            $event->result->allowed() ? EventOutcome::Success : EventOutcome::Denied,
            $application,
            $event->user,
            [
                'service' => $application->service->slug,
                'source' => $event->source->value,
                'result' => $event->result->value,
            ],
        );
    }
}
