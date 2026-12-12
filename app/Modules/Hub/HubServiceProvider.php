<?php

namespace App\Modules\Hub;

use App\Modules\Hub\Access\CheckServiceAccess;
use App\Modules\Hub\Access\Rules\LoginRequiredRule;
use App\Modules\Hub\Access\Rules\OfficeNetworkRule;
use App\Modules\Hub\Access\Rules\RegisteredUserRule;
use App\Modules\Hub\Access\Rules\RoleRule;
use App\Modules\Hub\Access\Rules\UnitRule;
use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Console\CheckApplicationsCommand;
use App\Modules\Hub\Console\EmergencyAdminCommand;
use App\Modules\Hub\Console\MonthlyReportCommand;
use App\Modules\Hub\Console\RefreshOfficeIpCommand;
use App\Modules\Hub\Events\ApplicationOpened;
use App\Modules\Hub\Filament\AdminPanelProvider;
use App\Modules\Hub\Http\Middleware\ApplyLoginSettings;
use App\Modules\Hub\Http\Middleware\CaptureVisitSource;
use App\Modules\Hub\Infrastructure\ChillerlanQrCodeGenerator;
use App\Modules\Hub\Infrastructure\DatabaseClickRecorder;
use App\Modules\Hub\Infrastructure\DdnsOfficeIpProvider;
use App\Modules\Hub\Infrastructure\HostResolver;
use App\Modules\Hub\Infrastructure\HttpHealthChecker;
use App\Modules\Hub\Infrastructure\ManualOfficeIpProvider;
use App\Modules\Hub\Infrastructure\PhpHostResolver;
use App\Modules\Hub\Listeners\RecordApplicationClick;
use App\Modules\Hub\Policies\UserPolicy;
use App\Modules\Hub\Reports\ServiceUsageSource;
use App\Modules\Hub\Retention\ClickLogRetention;
use App\Modules\Hub\Retention\LoginLogRetention;
use App\Modules\Hub\Settings\DataSettings;
use App\Modules\Hub\Settings\IdentitySettings;
use App\Modules\Hub\Support\IdentityFileReferences;
use App\Modules\Hub\Support\InstitutionIdentity;
use App\Shared\Contracts\ClickRecorder;
use App\Shared\Contracts\HealthChecker;
use App\Shared\Contracts\QrCodeGenerator;
use App\Shared\Models\User;
use App\Shared\Retention\AppEventRetention;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * Modul inti Hub: katalog layanan, login, aturan akses, Pengaturan, dan panel /admin.
 */
final class HubServiceProvider extends ServiceProvider
{
    /**
     * Urutan pemeriksaan akses /go (AC03). Aturan baru cukup ditambah di sini.
     *
     * @var list<class-string<Access\AccessRule>>
     */
    public const ACCESS_RULES = [
        LoginRequiredRule::class,
        RegisteredUserRule::class,
        RoleRule::class,
        UnitRule::class,
        OfficeNetworkRule::class,
    ];

    public function register(): void
    {
        $this->app->register(AdminPanelProvider::class);

        $this->app->bind(QrCodeGenerator::class, ChillerlanQrCodeGenerator::class);
        $this->app->bind(HealthChecker::class, HttpHealthChecker::class);
        $this->app->bind(ClickRecorder::class, DatabaseClickRecorder::class);
        $this->app->bind(HostResolver::class, PhpHostResolver::class);
        $this->app->singleton(CatalogCache::class);

        // Log mentah yang dibersihkan hub:prune-logs setelah masa simpan di Pengaturan > Data.
        $this->app->bind(AppEventRetention::class, fn (Application $app): AppEventRetention => new AppEventRetention(
            $app->make(DataSettings::class)->event_retention_months,
        ));
        $this->app->tag([ClickLogRetention::class, LoginLogRetention::class, AppEventRetention::class], 'retention.targets');

        // Berkas yang dirujuk lewat Pengaturan, bukan relasi fileable; dilindungi dari hub:prune-files.
        $this->app->tag([IdentityFileReferences::class], 'files.references');

        // Angka per seksi untuk dashboard pimpinan dan laporan bulanan (S8a).
        $this->app->tag([ServiceUsageSource::class], 'reports.unit_sources');

        $this->app->tag([ManualOfficeIpProvider::class, DdnsOfficeIpProvider::class], 'hub.office_ip_providers');
        $this->app->bind(OfficeNetworkRule::class, fn (Application $app): OfficeNetworkRule => new OfficeNetworkRule(
            $app->tagged('hub.office_ip_providers'),
        ));
        $this->app->bind(CheckServiceAccess::class, fn (Application $app): CheckServiceAccess => new CheckServiceAccess(
            array_map(fn (string $rule): Access\AccessRule => $app->make($rule), self::ACCESS_RULES),
        ));
    }

    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'hub');
        Blade::anonymousComponentPath(__DIR__.'/resources/views/components', 'hub');
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');

        $router->prependMiddlewareToGroup('web', ApplyLoginSettings::class);
        $router->pushMiddlewareToGroup('web', CaptureVisitSource::class);

        // Model User milik Shared; kebijakan kelola pegawai milik modul Hub.
        Gate::policy(User::class, UserPolicy::class);
        Gate::define('manageSettings', fn (User $user): bool => $user->isAdministrator());
        Gate::define('viewStatistics', fn (User $user): bool => $user->isAdministrator());
        Gate::define('viewAuditLog', fn (User $user): bool => $user->isAdministrator());
        Gate::define('viewLeaderDashboard', fn (User $user): bool => $user->isAdministrator() || $user->isLeader());

        Event::listen(ApplicationOpened::class, RecordApplicationClick::class);

        $this->configureViews();

        $this->configureRateLimiting();
        $this->configureConsole();
    }

    /**
     * BSSN kategori j: /go 60 per menit, login 5 per menit. Banyak pegawai kantor
     * berbagi satu IP publik, jadi /go dihitung per akun (tamu per IP) dan login
     * Google per IP dan sesi. Login sandi dan TOTP tetap per IP.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('go', fn (Request $request): Limit => Limit::perMinute(60)->by(
            $request->user() !== null ? 'go|user|'.$request->user()->getAuthIdentifier() : 'go|ip|'.$request->ip(),
        ));
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by('login|'.$request->ip()));
        // Banyak pegawai berbagi satu IP kantor (NAT): 5/menit per sesi, ditambah
        // batas 30/menit per IP agar membuang cookie tidak melewati pembatasan.
        RateLimiter::for('login-google', fn (Request $request): array => [
            Limit::perMinute(5)->by('login-google|'.$request->ip().'|'.$request->session()->getId()),
            Limit::perMinute(30)->by('login-google-ip|'.$request->ip()),
        ]);
    }

    /**
     * Identitas instansi (Pengaturan > Identitas) untuk tata letak publik, dan
     * angka masa simpan (Pengaturan > Data) untuk kebijakan privasi di /tentang.
     */
    private function configureViews(): void
    {
        View::composer(['hub::components.layouts.public', 'hub::auth.login'], function (\Illuminate\View\View $view): void {
            $view->with('identity', InstitutionIdentity::fromSettings(app(IdentitySettings::class)));
        });

        View::composer('hub::about', function (\Illuminate\View\View $view): void {
            $data = app(DataSettings::class);

            $view->with([
                'identity' => InstitutionIdentity::fromSettings(app(IdentitySettings::class)),
                'retention' => [
                    'click' => $data->click_log_retention_months,
                    'login' => $data->login_log_retention_months,
                    'events' => $data->event_retention_months,
                    'backup' => config('backup.cleanup.default_strategy.keep_all_backups_for_days'),
                ],
            ]);
        });
    }

    private function configureConsole(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([RefreshOfficeIpCommand::class, EmergencyAdminCommand::class, MonthlyReportCommand::class, CheckApplicationsCommand::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(RefreshOfficeIpCommand::class)->everyFiveMinutes()->withoutOverlapping();
            // Laporan bulan lalu, tanggal 1 pukul 07.00 WITA (zona waktu aplikasi).
            $schedule->command(MonthlyReportCommand::class)->monthlyOn(1, '07:00')->withoutOverlapping();
            // Cek status aplikasi yang ditandai (F12, S8b).
            $schedule->command(CheckApplicationsCommand::class)->everyFiveMinutes()->withoutOverlapping(10);
        });
    }
}
