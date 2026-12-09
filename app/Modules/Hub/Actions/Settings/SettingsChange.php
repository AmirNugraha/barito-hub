<?php

namespace App\Modules\Hub\Actions\Settings;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;
use Spatie\LaravelSettings\Settings;

/**
 * Pola bersama penyimpanan Pengaturan: periksa hak (hanya administrator),
 * simpan, catat settings.changed (nama kolom saja) di app_events, dan nilai
 * lama serta baru di activity_log (log_name settings).
 */
final class SettingsChange
{
    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @param  array<string, mixed>  $values
     * @return list<string> nama kolom yang berubah
     */
    public function apply(User $actor, Settings $settings, array $values, string $eventType = 'settings.changed'): array
    {
        Gate::forUser($actor)->authorize('manageSettings');

        $before = [];
        $after = [];

        foreach ($values as $property => $value) {
            $old = $settings->{$property};

            if ($old !== $value) {
                $before[$property] = $old;
                $after[$property] = $value;
                $settings->{$property} = $value;
            }
        }

        if ($after === []) {
            return [];
        }

        $settings->save();

        $changed = array_keys($after);

        $this->events->record($eventType, 'hub', EventOutcome::Success, actor: $actor, metadata: [
            'group' => $settings::group(),
            'changed_fields' => $changed,
        ]);

        activity('settings')
            ->causedBy($actor)
            ->event('updated')
            ->withProperties(['group' => $settings::group(), 'old' => $before, 'attributes' => $after])
            ->log($settings::group());

        return $changed;
    }
}
