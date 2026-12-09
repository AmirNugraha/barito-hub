<?php

namespace App\Shared\Events;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;

/**
 * Mencatat hasil backup harian ke app_events. Pesan eror tidak disimpan
 * (bisa memuat jalur server atau kredensial database); cukup kelas eksepsi.
 * Email kegagalan dikirim spatie/laravel-backup sendiri (config/backup.php).
 */
final class RecordBackupEvent
{
    public const EVENTS = [
        BackupWasSuccessful::class,
        BackupHasFailed::class,
        UnhealthyBackupWasFound::class,
        CleanupHasFailed::class,
    ];

    public function __construct(private readonly EventRecorder $events) {}

    public function handle(BackupWasSuccessful|BackupHasFailed|UnhealthyBackupWasFound|CleanupHasFailed $event): void
    {
        match (true) {
            $event instanceof BackupWasSuccessful => $this->succeeded($event),
            $event instanceof BackupHasFailed => $this->record('backup.failed', $event->diskName, [
                'exception' => class_basename($event->exception),
            ]),
            $event instanceof UnhealthyBackupWasFound => $this->record('backup.unhealthy', $event->diskName, [
                'checks' => $event->failureMessages->pluck('check')->values()->all(),
            ]),
            default => $this->record('backup.cleanup_failed', $event->diskName, [
                'exception' => class_basename($event->exception),
            ]),
        };
    }

    private function succeeded(BackupWasSuccessful $event): void
    {
        $encrypted = filled(config('backup.backup.password'));

        $this->events->record('backup.succeeded', 'shared', EventOutcome::Success, metadata: [
            'disk' => $event->diskName,
            'encrypted' => $encrypted,
        ]);

        if (! $encrypted && app()->environment('production')) {
            $this->events->record('backup.unencrypted', 'shared', EventOutcome::Failed, metadata: ['disk' => $event->diskName]);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function record(string $type, ?string $disk, array $metadata): void
    {
        $this->events->record($type, 'shared', EventOutcome::Failed, metadata: ['disk' => $disk, ...$metadata]);
    }
}
