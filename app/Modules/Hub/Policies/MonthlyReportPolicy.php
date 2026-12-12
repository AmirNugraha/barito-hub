<?php

namespace App\Modules\Hub\Policies;

use App\Modules\Hub\Models\MonthlyReport;
use App\Shared\Models\User;
use App\Shared\Support\UnitScope;

/**
 * Laporan bulanan per seksi (AC18): pimpinan dan administrator melihat
 * laporan dalam cakupan unitnya. Rekap balai hanya untuk cakupan semua unit.
 * Unduh juga mensyaratkan TOTP aktif, karena rutenya di luar panel /admin.
 */
final class MonthlyReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator() || $user->isLeader();
    }

    public function view(User $user, MonthlyReport $report): bool
    {
        if (! $this->viewAny($user)) {
            return false;
        }

        $scope = UnitScope::for($user);

        return $report->isOverall() ? $scope->isAll() : $scope->allows($report->unit_id);
    }

    public function download(User $user, MonthlyReport $report): bool
    {
        return $user->hasAppAuthentication() && $this->view($user, $report);
    }

    /**
     * Membuat ulang laporan satu bulan menyentuh berkas semua unit, jadi hanya
     * untuk cakupan semua unit.
     */
    public function regenerate(User $user): bool
    {
        return $this->viewAny($user) && UnitScope::for($user)->isAll();
    }
}
