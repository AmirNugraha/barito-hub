<?php

use App\Shared\Enums\UnitType;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use Spatie\Activitylog\Models\Activity;

it('mencatat unit.created, unit.updated, dan unit.deleted', function () {
    $admin = createAdministrator();
    $this->actingAs($admin);

    $unit = Unit::query()->create([
        'code' => 'KF',
        'name' => 'Kelompok Jabatan Fungsional',
        'type' => UnitType::FunctionalGroup,
    ]);
    $unit->update(['name' => 'Kelompok JF']);
    $unit->delete();

    $events = AppEvent::query()->orderBy('id')->get();

    expect($events->pluck('event_type')->all())->toBe(['unit.created', 'unit.updated', 'unit.deleted']);
    expect($events->pluck('module')->unique()->all())->toBe(['hub']);
    expect($events->pluck('subject_id')->unique()->all())->toBe([(string) $unit->id]);
    expect($events->pluck('actor_id')->unique()->all())->toBe([$admin->id]);
    expect($events[1]->metadata)->toEqual(['code' => 'KF', 'changed_fields' => ['name']]);
});

it('mencatat nilai lama dan baru unit di activity log', function () {
    $unit = Unit::factory()->create(['name' => 'Lama']);
    $unit->update(['name' => 'Baru']);

    $activity = Activity::query()->where('log_name', 'unit')->where('event', 'updated')->sole();

    expect($activity->properties['old']['name'] ?? null)->toBe('Lama')
        ->and($activity->properties['attributes']['name'] ?? null)->toBe('Baru');
});
