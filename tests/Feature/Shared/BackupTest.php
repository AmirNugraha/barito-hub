<?php

use App\Shared\Enums\EventOutcome;
use App\Shared\Models\AppEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;

/*
| AC12: backup harian terenkripsi berisi database dan disk privat, disimpan
| 30 hari di luar folder publik; kegagalan dikirim email dan dicatat.
*/

function scheduled(string $command): ?Event
{
    return collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, $command));
}

it('mengarsipkan database dan disk privat dengan enkripsi AES-256', function () {
    expect(config('backup.backup.source.databases'))->toBe([config('database.default')])
        ->and(config('backup.backup.source.files.include'))->toBe([storage_path('app'.DIRECTORY_SEPARATOR.'private')])
        ->and(config('backup.backup.source.files.exclude'))->toContain(storage_path('app'.DIRECTORY_SEPARATOR.'private').DIRECTORY_SEPARATOR.'livewire-tmp')
        ->and(config('backup.backup.encryption'))->toBe('aes256')
        ->and(config('backup.backup.verify_backup'))->toBeTrue()
        ->and(config('backup.backup.destination.disks'))->toBe(['backups']);
});

it('menyimpan arsip 30 hari di disk yang tidak bisa diakses dari web', function () {
    $root = (string) config('filesystems.disks.backups.root');

    expect(config('backup.cleanup.default_strategy.keep_all_backups_for_days'))->toBe(30)
        ->and(config('backup.cleanup.default_strategy.keep_daily_backups_for_days'))->toBe(0)
        ->and(str_starts_with(realpath(dirname($root)) ?: $root, public_path()))->toBeFalse()
        ->and(config('filesystems.disks.backups.serve'))->toBeFalse()
        ->and(config('backup.monitor_backups.0.health_checks'))->toHaveKey(MaximumAgeInDays::class, 1);
});

it('menjadwalkan backup pukul 01.00 WITA, pembersihan, pemantauan, dan antrean', function () {
    expect(config('app.timezone'))->toBe('Asia/Makassar')
        ->and(scheduled('backup:run')->expression)->toBe('0 1 * * *')
        ->and(scheduled('backup:clean')->expression)->toBe('50 0 * * *')
        ->and(scheduled('backup:monitor')->expression)->toBe('0 8 * * *')
        ->and(scheduled('queue:work')->expression)->toBe('* * * * *')
        ->and(scheduled('queue:work')->command)->toContain('--stop-when-empty');
});

it('mencatat backup gagal tanpa pesan eror dan mengirim email ke staf IT', function () {
    config([
        'backup.notifications.mail.to' => ['staf.it@example.com'],
        'backup.notifications.notifications.'.BackupHasFailedNotification::class => ['mail'],
    ]);
    Notification::fake();

    event(new BackupHasFailed(new Exception('mysqldump: Access denied for user hub password=rahasia'), 'backups', 'barito-hub'));

    $event = AppEvent::query()->where('event_type', 'backup.failed')->sole();
    expect($event->outcome)->toBe(EventOutcome::Failed)
        ->and($event->module)->toBe('shared')
        ->and($event->metadata)->toEqual(['disk' => 'backups', 'exception' => 'Exception'])
        ->and(json_encode($event->getAttributes()))->not->toContain('rahasia');

    Notification::assertSentTo(new Notifiable, BackupHasFailedNotification::class, function ($notification, array $channels, $notifiable): bool {
        return $channels === ['mail'] && $notifiable->routeNotificationForMail() === ['staf.it@example.com'];
    });
});

it('tidak mengirim email saat backup berhasil, tetapi mencatatnya', function () {
    Notification::fake();
    config(['backup.backup.password' => 'sandi-arsip']);

    event(new BackupWasSuccessful('backups', 'barito-hub'));

    Notification::assertNotSentTo(new Notifiable, BackupWasSuccessfulNotification::class);
    expect(AppEvent::query()->where('event_type', 'backup.succeeded')->sole()->metadata)->toEqual(['disk' => 'backups', 'encrypted' => true]);
});

it('memperingatkan backup tanpa kata sandi di production', function () {
    config(['backup.backup.password' => null]);
    app()->detectEnvironment(fn () => 'production');

    event(new BackupWasSuccessful('backups', 'barito-hub'));

    expect(AppEvent::query()->where('event_type', 'backup.unencrypted')->count())->toBe(1);
});

it('mencatat backup yang tidak sehat beserta nama pemeriksaannya', function () {
    event(new UnhealthyBackupWasFound('backups', 'barito-hub', collect([['check' => 'MaximumAgeInDays', 'message' => 'Backup terlalu lama']])));

    expect(AppEvent::query()->where('event_type', 'backup.unhealthy')->sole()->metadata)
        ->toEqual(['disk' => 'backups', 'checks' => ['MaximumAgeInDays']]);
});

it('tidak mengirim email kegagalan bila alamat staf IT belum diisi', function () {
    $config = require base_path('config/backup.php');

    expect($config['notifications']['mail']['to'])->toBeArray()
        ->and($config['notifications']['notifications'][BackupWasSuccessfulNotification::class])->toBe([]);
});
