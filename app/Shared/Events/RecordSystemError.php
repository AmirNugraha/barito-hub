<?php

namespace App\Shared\Events;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Mencatat eksepsi tak tertangani sebagai system.error di app_events. Hanya
 * kelas eksepsi yang disimpan (pesan bisa berisi data pribadi), dan paling
 * banyak satu baris per menit per kelas agar lonjakan eror tidak membanjiri.
 */
final class RecordSystemError
{
    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(Throwable $exception): void
    {
        $class = $exception::class;

        try {
            RateLimiter::attempt('system-error|'.hash('sha256', $class), 1, function () use ($class): void {
                $this->events->record('system.error', 'shared', EventOutcome::Failed, metadata: [
                    'exception' => class_basename($class),
                ]);
            }, 60);
        } catch (Throwable) {
            // Database atau cache sedang bermasalah: log berkas tetap mencatat eksepsinya.
        }
    }
}
