<?php

namespace App\Modules\Hub\Actions\Settings;

use App\Modules\Hub\Infrastructure\HostResolver;
use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;

/**
 * Membaca IP kantor dari nama host DDNS router. Dijalankan scheduler tiap 5
 * menit; bila IP berganti, hub ikut berganti paling lambat 5 menit kemudian.
 * Bila pembacaan gagal, IP terakhir tetap dipakai dan kegagalan dicatat.
 */
final class RefreshOfficeIp
{
    public function __construct(
        private readonly OfficeNetworkSettings $settings,
        private readonly HostResolver $resolver,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @return string|null IP yang berlaku setelah pembacaan
     */
    public function __invoke(): ?string
    {
        $host = $this->settings->ddns_host;

        if ($host === null || $host === '') {
            return null;
        }

        $addresses = $this->resolver->resolve($host);

        if ($addresses === []) {
            $this->events->record('office_ip.refresh_failed', 'hub', EventOutcome::Failed, metadata: ['host' => $host]);

            return $this->settings->ddns_ip;
        }

        $ip = $addresses[0];
        $previous = $this->settings->ddns_ip;

        $this->settings->ddns_ip = $ip;
        $this->settings->ddns_resolved_at = now()->toIso8601String();
        $this->settings->save();

        if ($ip !== $previous) {
            $this->events->record('office_ip.changed', 'hub', EventOutcome::Success, metadata: [
                'host' => $host,
                'had_previous' => $previous !== null,
            ]);
        }

        return $ip;
    }
}
