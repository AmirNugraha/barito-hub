<?php

namespace App\Shared\Actions\Retention;

use App\Shared\Contracts\EventRecorder;
use App\Shared\Contracts\RetentionTarget;
use App\Shared\Enums\EventOutcome;
use App\Shared\Retention\RetentionWindow;
use App\Shared\Retention\RollupLedger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Menghapus baris log mentah yang lebih tua dari masa simpan. Setiap hari yang
 * akan dihapus direkap dulu; bila rekap satu hari gagal, penghapusan berhenti
 * sebelum hari itu. Satu-satunya tempat aplikasi menghapus baris app_events.
 */
final class PruneExpiredRecords
{
    private const CHUNK = 1000;

    public function __construct(
        private readonly RunDailyRollup $runRollup,
        private readonly RollupLedger $ledger,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @return array{table: string, deleted: int, before: string, complete: bool}
     */
    public function __invoke(RetentionTarget $target): array
    {
        $before = RetentionWindow::cutoff($target);
        $complete = true;

        if (($rollup = $target->rollup()) !== null && ($day = RetentionWindow::oldestDay($target)) !== null) {
            for (; $day->lessThan($before); $day = $day->addDay()) {
                if ($this->ledger->isDone($rollup, $day)) {
                    continue;
                }

                try {
                    ($this->runRollup)($target, $day);
                } catch (Throwable $e) {
                    report($e);
                    $before = $day;
                    $complete = false;
                    break;
                }
            }
        }

        $deleted = $this->deleteOlderThan($target, $before);

        if ($deleted > 0 || ! $complete) {
            $this->events->record('data.pruned', 'shared', $complete ? EventOutcome::Success : EventOutcome::Failed, metadata: [
                'table' => $target->table(),
                'deleted' => $deleted,
                'before' => $before->toDateString(),
                'retention_months' => $target->retentionMonths(),
            ]);
        }

        return ['table' => $target->table(), 'deleted' => $deleted, 'before' => $before->toDateString(), 'complete' => $complete];
    }

    private function deleteOlderThan(RetentionTarget $target, CarbonImmutable $before): int
    {
        $deleted = 0;

        do {
            $ids = DB::table($target->table())
                ->where($target->timestampColumn(), '<', $before)
                ->orderBy('id')
                ->limit(self::CHUNK)
                ->pluck('id');

            if ($ids->isNotEmpty()) {
                $deleted += DB::table($target->table())->whereIn('id', $ids->all())->delete();
            }
        } while ($ids->count() === self::CHUNK);

        return $deleted;
    }
}
