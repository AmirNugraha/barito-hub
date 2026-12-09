<?php

namespace App\Shared\Actions\Retention;

use App\Shared\Contracts\RetentionTarget;
use App\Shared\Retention\RetentionWindow;
use App\Shared\Retention\RollupLedger;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Merekap satu hari log mentah ke tabel statistik dan mencatatnya di buku
 * daily_rollups. Hari yang log mentahnya sudah dibersihkan tidak direkap
 * ulang, agar rekap permanen tidak tertimpa data yang sudah tidak lengkap.
 */
final class RunDailyRollup
{
    public function __construct(private readonly RollupLedger $ledger) {}

    /**
     * @return int|null Jumlah baris rekap, atau null bila hari dilewati.
     */
    public function __invoke(RetentionTarget $target, CarbonImmutable $date): ?int
    {
        $rollup = $target->rollup();
        $day = $date->startOfDay();

        if ($rollup === null) {
            return null;
        }

        if ($day->greaterThanOrEqualTo(CarbonImmutable::now()->startOfDay())) {
            throw new InvalidArgumentException('Hanya hari yang sudah lewat yang bisa direkap.');
        }

        if ($day->lessThan(RetentionWindow::cutoff($target)) && $this->ledger->isDone($rollup, $day)) {
            return null;
        }

        return DB::transaction(function () use ($rollup, $day): int {
            $rows = $rollup->rollup($day);
            $this->ledger->markDone($rollup, $day, $rows);

            return $rows;
        });
    }
}
