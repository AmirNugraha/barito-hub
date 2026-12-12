<?php

namespace App\Modules\Hub\Actions\Reports;

use App\Modules\Hub\Models\MonthlyReport;
use App\Shared\Actions\Files\StreamStoredFile;
use App\Shared\Contracts\EventRecorder;
use App\Shared\Enums\EventOutcome;
use App\Shared\Models\User;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Mengunduh satu laporan bulanan setelah MonthlyReportPolicy::download
 * memastikan laporan itu masuk cakupan unit pengguna.
 */
final class DownloadMonthlyReport
{
    public function __construct(
        private readonly StreamStoredFile $stream,
        private readonly EventRecorder $events,
    ) {}

    public function __invoke(User $user, string $publicId): StreamedResponse
    {
        $report = MonthlyReport::query()->with('file')->wherePublicId($publicId)->first();

        if ($report === null || $report->file === null) {
            throw new NotFoundHttpException;
        }

        Gate::forUser($user)->authorize('download', $report);

        $this->events->record('report.monthly.downloaded', 'hub', EventOutcome::Success, $report, $user, [
            'period' => $report->reportPeriod()->key(),
            'scope_key' => $report->scope_key,
        ]);

        return ($this->stream)($report->file);
    }
}
