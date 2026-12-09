<?php

use App\Modules\Hub\Actions\Settings\UpdateGroupSettings;
use App\Modules\Hub\Retention\ClickLogRetention;
use App\Modules\Hub\Settings\DataSettings;
use App\Shared\Actions\Retention\PruneExpiredRecords;
use App\Shared\Actions\Retention\RunDailyRollup;
use App\Shared\Console\PruneLogsCommand;
use App\Shared\Console\RollupDailyCommand;
use App\Shared\Contracts\DailyRollup;
use App\Shared\Contracts\RetentionTarget;
use App\Shared\Models\AppEvent;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use App\Shared\Retention\AppEventRetention;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

/*
| Retensi dan rekap harian (S3): log mentah dibersihkan setelah masa simpan,
| tetapi hanya setelah setiap harinya direkap ke tabel statistik permanen.
*/

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00'));
});

function insertClick(string $at, ?int $userId = null, string $result = 'allowed', string $source = 'direct', int $serviceId = 1, int $applicationId = 1): void
{
    DB::table('click_logs')->insert([
        'service_id' => $serviceId,
        'application_id' => $applicationId,
        'user_id' => $userId,
        'source' => $source,
        'result' => $result,
        'ip_hash' => null,
        'clicked_at' => $at,
    ]);
}

function insertEvent(string $at, string $type = 'auth.login.success', ?int $actorId = null, string $outcome = 'success'): void
{
    DB::table('app_events')->insert([
        'occurred_at' => $at,
        'event_type' => $type,
        'module' => 'hub',
        'outcome' => $outcome,
        'actor_id' => $actorId,
        'created_at' => $at,
    ]);
}

it('merekap klik per hari, seksi, sumber, dan hasil', function () {
    $unit = Unit::factory()->create();
    $user = User::factory()->create(['unit_id' => $unit->id]);

    insertClick('2026-12-10 00:00:00', $user->id);
    insertClick('2026-12-10 23:59:59', $user->id);
    insertClick('2026-12-10 12:00:00', null, 'need_login', 'qr');
    insertClick('2026-12-11 00:00:00', $user->id);

    $rows = app(RunDailyRollup::class)(app(ClickLogRetention::class), CarbonImmutable::parse('2026-12-10'));

    $stats = DB::table('click_stats_daily')->orderBy('total', 'desc')->get();

    expect($rows)->toBe(2)
        ->and($stats)->toHaveCount(2)
        ->and((array) $stats[0])->toMatchArray(['unit_id' => $unit->id, 'source' => 'direct', 'result' => 'allowed', 'total' => 2])
        ->and((array) $stats[1])->toMatchArray(['unit_id' => null, 'source' => 'qr', 'result' => 'need_login', 'total' => 1])
        ->and(DB::table('daily_rollups')->where('name', 'click_logs')->where('date', '2026-12-10')->value('rows'))->toBe(2);
});

it('rekap idempoten: menjalankan ulang tidak menggandakan angka', function () {
    insertClick('2026-12-10 08:00:00');
    insertEvent('2026-12-10 08:00:00');

    $this->artisan(RollupDailyCommand::class, ['--date' => '2026-12-10'])->assertSuccessful();
    $this->artisan(RollupDailyCommand::class, ['--date' => '2026-12-10'])->assertSuccessful();

    expect(DB::table('click_stats_daily')->sum('total'))->toEqual(1)
        ->and(DB::table('event_stats_daily')->sum('total'))->toEqual(1)
        ->and(DB::table('daily_rollups')->count())->toBe(2);
});

it('merekap kejadian beserta pelaku unik', function () {
    insertEvent('2026-12-10 08:00:00', actorId: 1);
    insertEvent('2026-12-10 09:00:00', actorId: 1);
    insertEvent('2026-12-10 10:00:00', actorId: 2);
    insertEvent('2026-12-10 11:00:00', 'auth.login.failed', null, 'failed');

    app(RunDailyRollup::class)(new AppEventRetention(12), CarbonImmutable::parse('2026-12-10'));

    expect((array) DB::table('event_stats_daily')->where('event_type', 'auth.login.success')->sole())
        ->toMatchArray(['date' => '2026-12-10', 'module' => 'hub', 'outcome' => 'success', 'total' => 3, 'unique_actors' => 2])
        ->and(DB::table('event_stats_daily')->where('event_type', 'auth.login.failed')->value('total'))->toBe(1);
});

it('tanpa opsi mengisi semua hari yang belum direkap sampai kemarin', function () {
    insertClick('2026-12-12 08:00:00');
    insertClick('2026-12-14 08:00:00');
    insertClick('2026-12-15 08:00:00'); // hari ini, belum direkap

    $this->artisan(RollupDailyCommand::class)->assertSuccessful();

    expect(DB::table('daily_rollups')->where('name', 'click_logs')->pluck('date')->all())
        ->toBe(['2026-12-12', '2026-12-13', '2026-12-14'])
        ->and(DB::table('click_stats_daily')->sum('total'))->toEqual(2);
});

it('menolak merekap hari ini dan format tanggal salah', function () {
    expect(fn () => app(RunDailyRollup::class)(app(ClickLogRetention::class), CarbonImmutable::parse('2026-12-15')))
        ->toThrow(InvalidArgumentException::class);

    $this->artisan(RollupDailyCommand::class, ['--date' => '15-12-2026'])->assertFailed();
});

it('membersihkan log lebih tua dari masa simpan setelah direkap, dan menyimpan rekapnya', function () {
    insertClick('2025-12-14 23:00:00'); // lebih tua dari 12 bulan
    insertClick('2025-12-15 00:00:00'); // tepat di batas, disimpan
    DB::table('login_logs')->insert(['success' => true, 'method' => 'google', 'created_at' => '2025-12-01 08:00:00']);
    DB::table('login_logs')->insert(['success' => true, 'method' => 'google', 'created_at' => '2026-12-01 08:00:00']);
    insertEvent('2025-12-14 08:00:00');
    insertEvent('2026-12-14 08:00:00');

    $this->artisan(PruneLogsCommand::class)->assertSuccessful();

    expect(DB::table('click_logs')->pluck('clicked_at')->all())->toBe(['2025-12-15 00:00:00'])
        ->and(DB::table('login_logs')->count())->toBe(1)
        ->and(DB::table('app_events')->where('occurred_at', '<', '2025-12-15')->count())->toBe(0)
        ->and(DB::table('click_stats_daily')->where('date', '2025-12-14')->value('total'))->toBe(1)
        ->and(DB::table('event_stats_daily')->where('date', '2025-12-14')->value('total'))->toBe(1);

    $pruned = AppEvent::query()->where('event_type', 'data.pruned')->get();

    expect($pruned->pluck('metadata.table')->sort()->values()->all())->toBe(['app_events', 'click_logs', 'login_logs'])
        ->and($pruned->firstWhere('metadata.table', 'click_logs')?->metadata)
        ->toMatchArray(['deleted' => 1, 'before' => '2025-12-15', 'retention_months' => 12]);

    // Menjalankan ulang aman: tidak ada yang dihapus, rekap tidak tertimpa.
    $this->artisan(PruneLogsCommand::class)->assertSuccessful();
    $this->artisan(RollupDailyCommand::class, ['--date' => '2025-12-14'])->assertSuccessful();

    expect(AppEvent::query()->where('event_type', 'data.pruned')->count())->toBe(3)
        ->and(DB::table('click_stats_daily')->where('date', '2025-12-14')->value('total'))->toBe(1);
});

it('masa simpan diambil dari Pengaturan > Data', function () {
    $settings = app(DataSettings::class);
    $settings->click_log_retention_months = 3;
    $settings->save();

    insertClick('2026-09-14 08:00:00');
    insertClick('2026-09-15 08:00:00');

    $this->artisan(PruneLogsCommand::class)->assertSuccessful();

    expect(DB::table('click_logs')->count())->toBe(1);
});

it('berhenti sebelum hari yang gagal direkap dan mencatat kegagalan', function () {
    $failing = new class implements DailyRollup
    {
        public function name(): string
        {
            return 'uji';
        }

        public function rollup(CarbonImmutable $date): int
        {
            if ($date->toDateString() === '2025-12-12') {
                throw new RuntimeException('gagal');
            }

            return 0;
        }
    };

    $target = new class($failing) implements RetentionTarget
    {
        public function __construct(private readonly DailyRollup $rollup) {}

        public function table(): string
        {
            return 'click_logs';
        }

        public function timestampColumn(): string
        {
            return 'clicked_at';
        }

        public function retentionMonths(): int
        {
            return 12;
        }

        public function rollup(): DailyRollup
        {
            return $this->rollup;
        }
    };

    insertClick('2025-12-11 08:00:00');
    insertClick('2025-12-12 08:00:00');
    insertClick('2025-12-13 08:00:00');

    $result = app(PruneExpiredRecords::class)($target);

    expect($result)->toMatchArray(['deleted' => 1, 'before' => '2025-12-12', 'complete' => false])
        ->and(DB::table('click_logs')->count())->toBe(2)
        ->and(AppEvent::query()->where('event_type', 'data.pruned')->sole()->outcome->value)->toBe('failed');
});

it('model AppEvent tetap menolak penghapusan lewat Eloquent', function () {
    insertEvent('2026-12-10 08:00:00');

    expect(fn () => AppEvent::query()->firstOrFail()->delete())->toThrow(LogicException::class);
});

it('menjadwalkan rekap 00.30 dan pembersihan 02.00, tanpa model:prune', function () {
    $events = collect(app(Schedule::class)->events());

    $find = fn (string $needle) => $events->first(fn ($event) => str_contains((string) $event->command, $needle));

    expect($find('hub:rollup-daily')?->expression)->toBe('30 0 * * *')
        ->and($find('hub:prune-logs')?->expression)->toBe('0 2 * * *')
        ->and($find('model:prune'))->toBeNull();
});

it('masa simpan minimal 3 bulan', function () {
    $this->actingAs($admin = createAdministrator());

    expect(fn () => app(UpdateGroupSettings::class)($admin, 'data', [
        'click_log_retention_months' => 1,
        'login_log_retention_months' => 12,
        'event_retention_months' => 12,
    ]))->toThrow(ValidationException::class);
});

it('hanya kelas retensi Shared yang menyebut tabel app_events untuk menghapus', function () {
    $files = collect(File::allFiles(app_path()))
        ->filter(fn (SplFileInfo $file) => str_contains($file->getContents(), "'app_events'"))
        ->map(fn (SplFileInfo $file) => str_replace('\\', '/', $file->getRelativePathname()))
        ->sort()->values()->all();

    expect($files)->toBe(['Shared/Retention/AppEventRetention.php', 'Shared/Retention/EventDailyRollup.php']);
});

it('instalasi baru dengan log hari ini saja tetap menandai kemarin sudah direkap', function () {
    insertEvent('2026-12-15 08:00:00');

    $this->artisan(RollupDailyCommand::class)->assertSuccessful();

    expect(DB::table('daily_rollups')->orderBy('name')->pluck('date', 'name')->all())
        ->toBe(['app_events' => '2026-12-14', 'click_logs' => '2026-12-14']);
});
