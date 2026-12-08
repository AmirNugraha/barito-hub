<?php

namespace App\Modules\Hub;

use App\Modules\Hub\Catalog\CatalogCache;
use App\Modules\Hub\Filament\AdminPanelProvider;
use App\Modules\Hub\Http\Middleware\CaptureVisitSource;
use App\Modules\Hub\Infrastructure\ChillerlanQrCodeGenerator;
use App\Modules\Hub\Policies\UserPolicy;
use App\Shared\Contracts\QrCodeGenerator;
use App\Shared\Models\User;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Modul inti Hub: katalog layanan, aturan akses, dan panel /admin.
 */
final class HubServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(AdminPanelProvider::class);

        $this->app->bind(QrCodeGenerator::class, ChillerlanQrCodeGenerator::class);
        $this->app->singleton(CatalogCache::class);
    }

    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        $this->loadViewsFrom(__DIR__.'/resources/views', 'hub');
        Blade::anonymousComponentPath(__DIR__.'/resources/views/components', 'hub');
        $this->loadRoutesFrom(__DIR__.'/routes/web.php');

        $router->pushMiddlewareToGroup('web', CaptureVisitSource::class);

        // Model User milik Shared; kebijakan kelola pegawai milik modul Hub.
        Gate::policy(User::class, UserPolicy::class);
    }
}
