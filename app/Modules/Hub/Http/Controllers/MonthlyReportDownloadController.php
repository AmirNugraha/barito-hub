<?php

namespace App\Modules\Hub\Http\Controllers;

use App\Modules\Hub\Actions\Reports\DownloadMonthlyReport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GET /admin/laporan-bulanan/{report}/unduh: unduh laporan bulanan sesuai cakupan unit.
 */
final class MonthlyReportDownloadController
{
    public function __invoke(Request $request, string $report, DownloadMonthlyReport $download): StreamedResponse
    {
        return $download($request->user(), $report);
    }
}
