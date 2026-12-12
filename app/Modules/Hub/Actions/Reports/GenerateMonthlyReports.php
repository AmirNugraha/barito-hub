<?php

namespace App\Modules\Hub\Actions\Reports;

use App\Modules\Hub\Models\MonthlyReport;
use App\Modules\Hub\Reports\ReportSources;
use App\Modules\Hub\Reports\XlsxWorkbook;
use App\Shared\Actions\Files\DeleteStoredFile;
use App\Shared\Actions\Files\StoreGeneratedFile;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Data\ReportPeriod;
use App\Shared\Enums\EventOutcome;
use App\Shared\Enums\FileCategory;
use App\Shared\Models\StoredFile;
use App\Shared\Models\Unit;
use App\Shared\Models\User;
use App\Shared\Support\UnitScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membuat laporan bulanan XLSX (AC18): satu berkas rekap balai ditambah satu
 * berkas per unit aktif. Tiap berkas berisi satu lembar per sumber (layanan,
 * surat, BMN) dan lembar Keterangan. Laporan yang sudah ada diganti bila
 * $replace, dan berkas lamanya dihapus.
 */
final class GenerateMonthlyReports
{
    public const MAX_MONTHS_BACK = 24;

    public function __construct(
        private readonly ReportSources $sources,
        private readonly XlsxWorkbook $workbook,
        private readonly StoreGeneratedFile $store,
        private readonly DeleteStoredFile $delete,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @param  string  $trigger  "command" (hub:monthly-report, terjadwal atau CLI) atau "manual" (tombol Buat ulang)
     * @return list<MonthlyReport> laporan yang dibuat; kosong bila sudah ada dan tidak diganti
     *
     * @throws ValidationException
     */
    public function __invoke(ReportPeriod $period, ?User $actor = null, bool $replace = true, string $trigger = 'manual'): array
    {
        $this->ensureAllowed($period);

        if (! $replace && $this->exists($period, null)) {
            return [];
        }

        $reports = [$this->generate($period, null, $actor)];

        foreach (Unit::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get() as $unit) {
            $reports[] = $this->generate($period, $unit, $actor);
        }

        $this->events->record('report.monthly.generated', 'hub', EventOutcome::Success, $reports[0], $actor, [
            'period' => $period->key(),
            'files' => count($reports),
            'trigger' => $trigger,
        ]);

        return $reports;
    }

    /**
     * @throws ValidationException
     */
    private function ensureAllowed(ReportPeriod $period): void
    {
        if ($period->isCurrent() || $period->isFuture()) {
            throw ValidationException::withMessages(['period' => __('reports.errors.period_not_closed')]);
        }

        if ($period->start()->lessThan(ReportPeriod::current()->subMonths(self::MAX_MONTHS_BACK)->start())) {
            throw ValidationException::withMessages(['period' => __('reports.errors.period_too_old', ['months' => self::MAX_MONTHS_BACK])]);
        }
    }

    private function exists(ReportPeriod $period, ?Unit $unit): bool
    {
        return MonthlyReport::query()
            ->whereDate('period', $period->start()->toDateString())
            ->where('scope_key', MonthlyReport::scopeKeyFor($unit?->id))
            ->exists();
    }

    private function generate(ReportPeriod $period, ?Unit $unit, ?User $actor): MonthlyReport
    {
        $scope = $unit === null ? UnitScope::all() : UnitScope::units($unit->id);
        $scopeLabel = $unit === null ? __('reports.monthly.scope_all') : $unit->name;
        $generatedAt = now();

        $sheets = [];

        foreach ($this->sources->all() as $source) {
            $sheets[] = ['name' => $source->title(), 'headings' => $source->headings(), 'rows' => $source->rows($period, $scope)];
        }

        $sheets[] = ['name' => __('reports.monthly.info_sheet'), 'headings' => [], 'rows' => [
            [__('reports.monthly.info.title'), ''],
            [__('reports.monthly.info.period'), $period->label()],
            [__('reports.monthly.info.scope'), $scopeLabel],
            [__('reports.monthly.info.generated_at'), $generatedAt->format('d-m-Y H:i').' WITA'],
            [__('reports.monthly.info.classification'), __('reports.monthly.info.classification_value')],
            [__('reports.monthly.info.note'), __('reports.monthly.info.note_value')],
        ]];

        $name = __('reports.monthly.file_name', ['scope' => $unit === null ? 'Balai' : $unit->code, 'period' => $period->key()]).'.xlsx';
        $file = ($this->store)($this->workbook->write($sheets), FileCategory::MonthlyReport, $name, 'xlsx');

        [$report, $replaced] = DB::transaction(function () use ($period, $unit, $actor, $file, $generatedAt): array {
            $report = MonthlyReport::query()
                ->whereDate('period', $period->start()->toDateString())
                ->where('scope_key', MonthlyReport::scopeKeyFor($unit?->id))
                ->lockForUpdate()
                ->first() ?? new MonthlyReport([
                    'period' => $period->start()->toDateString(),
                    'unit_id' => $unit?->id,
                    'scope_key' => MonthlyReport::scopeKeyFor($unit?->id),
                ]);

            $replaced = $report->exists ? $report->stored_file_id : null;

            $report->fill([
                'stored_file_id' => $file->id,
                'generated_at' => $generatedAt,
                'generated_by' => $actor?->id,
            ])->save();

            $file->forceFill(['fileable_type' => $report->getMorphClass(), 'fileable_id' => $report->id])->save();

            return [$report, $replaced];
        });

        if ($replaced !== null) {
            $old = StoredFile::query()->find($replaced);

            if ($old !== null) {
                ($this->delete)($old, $actor, reason: 'replaced');
            }
        }

        return $report;
    }
}
