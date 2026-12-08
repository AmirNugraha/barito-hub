<?php

namespace App\Shared\Providers;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Events\DatabaseEventRecorder;
use App\Shared\Events\RecordAppEvent;
use App\Shared\Support\IdentifierHasher;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Layanan bersama yang dipakai semua modul: pencatat kejadian dan penyamar
 * pengenal pribadi.
 */
final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EventRecorder::class, DatabaseEventRecorder::class);

        $this->app->singleton(IdentifierHasher::class, function (): IdentifierHasher {
            /** @var string $key */
            $key = config('app.key');

            return new IdentifierHasher($key);
        });
    }

    public function boot(): void
    {
        Event::listen(RecordAppEvent::EVENTS, RecordAppEvent::class);
    }
}
