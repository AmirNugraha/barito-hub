<?php

namespace App\Modules\Hub\Actions\Settings;

use App\Modules\Hub\Settings\OfficeNetworkSettings;
use App\Shared\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * "Tambahkan IP saya saat ini": cadangan bila DDNS bermasalah. IP berlaku
 * sampai masa berlakunya habis, lalu otomatis diabaikan (AC05).
 */
final class AddTemporaryOfficeIp
{
    public const ALLOWED_HOURS = [1, 8, 24];

    public function __construct(
        private readonly OfficeNetworkSettings $settings,
        private readonly SettingsChange $change,
    ) {}

    public function __invoke(User $actor, string $ip, int $hours, ?string $label = null): void
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            throw ValidationException::withMessages(['ip' => __('settings.office_network.invalid_ip')]);
        }

        if (! in_array($hours, self::ALLOWED_HOURS, true)) {
            throw ValidationException::withMessages(['hours' => __('settings.office_network.invalid_duration')]);
        }

        // IP yang sama diganti, dan yang sudah kedaluwarsa dibuang.
        $entries = array_values(array_filter(
            $this->settings->temporary_ips,
            fn (array $entry): bool => $entry['ip'] !== $ip && now()->lt($entry['expires_at']),
        ));

        $entries[] = [
            'ip' => $ip,
            'label' => $label !== null && trim($label) !== '' ? trim($label) : null,
            'expires_at' => now()->addHours($hours)->toIso8601String(),
            'added_by' => $actor->id,
        ];

        $this->change->apply($actor, $this->settings, ['temporary_ips' => $entries], 'office_ip.temporary_added');
    }
}
