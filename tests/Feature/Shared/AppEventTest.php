<?php

use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Events\DatabaseEventRecorder;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use App\Shared\Support\IdentifierHasher;
use Illuminate\Support\Facades\Context;

it('memakai DatabaseEventRecorder sebagai implementasi EventRecorder', function () {
    expect(app(EventRecorder::class))->toBeInstanceOf(DatabaseEventRecorder::class);
});

it('mencatat kejadian lengkap dengan pelaku, subjek, ip hash, dan request id', function () {
    $user = createUserWithRole('pegawai');
    $unit = Unit::factory()->create();
    Context::add('request_id', 'req-123');
    $this->actingAs($user);

    app(EventRecorder::class)->record(
        type: 'test.happened',
        module: 'hub',
        outcome: EventOutcome::Denied,
        subject: $unit,
        metadata: ['alasan' => 'contoh'],
    );

    $event = AppEvent::query()->where('event_type', 'test.happened')->sole();

    expect($event->module)->toBe('hub')
        ->and($event->outcome)->toBe(EventOutcome::Denied)
        ->and($event->actor_id)->toBe($user->id)
        ->and($event->actor_role)->toBe('pegawai')
        ->and($event->subject_type)->toBe(Unit::class)
        ->and($event->subject_id)->toBe((string) $unit->id)
        ->and($event->request_id)->toBe('req-123')
        ->and($event->ip_hash)->toBe(app(IdentifierHasher::class)->hash('127.0.0.1'))
        ->and($event->ip_hash)->not->toContain('127.0.0.1')
        ->and($event->metadata)->toEqual(['alasan' => 'contoh'])
        ->and($event->occurred_at)->not->toBeNull();
});

it('membuang kunci rahasia dari metadata', function () {
    app(EventRecorder::class)->record('test.secret', 'shared', EventOutcome::Success, metadata: [
        'password' => 'jangan',
        'api_key' => 'jangan',
        'nested' => ['token' => 'jangan', 'aman' => 'boleh'],
        'aman' => 'boleh',
    ]);

    expect(AppEvent::query()->sole()->metadata)->toEqual([
        'nested' => ['aman' => 'boleh'],
        'aman' => 'boleh',
    ]);
});

it('menolak perubahan baris app_events', function () {
    app(EventRecorder::class)->record('test.immutable', 'shared', EventOutcome::Success);
    $event = AppEvent::query()->sole();

    $event->event_type = 'diubah';

    expect(fn () => $event->save())->toThrow(LogicException::class);
    expect(AppEvent::query()->sole()->event_type)->toBe('test.immutable');
});

it('menolak penghapusan baris app_events', function () {
    app(EventRecorder::class)->record('test.immutable', 'shared', EventOutcome::Success);
    $event = AppEvent::query()->sole();

    expect(fn () => $event->delete())->toThrow(LogicException::class);
    expect(AppEvent::query()->count())->toBe(1);
});

it('tidak memakai kolom updated_at', function () {
    app(EventRecorder::class)->record('test.columns', 'shared', EventOutcome::Success);

    expect(AppEvent::query()->sole()->getAttributes())->not->toHaveKey('updated_at');
});

it('mengisi request id lewat middleware dan header respons', function () {
    $response = $this->get('/up');

    $response->assertOk();
    expect($response->headers->get('X-Request-Id'))->toMatch('/^[0-9a-f-]{36}$/');
});

it('tidak menyimpan pengguna tanpa role sebagai actor_role', function () {
    $user = User::factory()->create();

    app(EventRecorder::class)->record('test.norole', 'shared', EventOutcome::Success, actor: $user);

    expect(AppEvent::query()->sole())
        ->actor_id->toBe($user->id)
        ->actor_role->toBeNull();
});
