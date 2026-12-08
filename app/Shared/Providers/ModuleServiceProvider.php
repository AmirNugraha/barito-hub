<?php

namespace App\Shared\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Mendaftarkan service provider modul yang aktif di config/modules.php.
 */
final class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ($this->enabledProviders() as $provider) {
            $this->app->register($provider);
        }
    }

    /**
     * @return list<class-string<ServiceProvider>>
     */
    public function enabledProviders(): array
    {
        /** @var array<string, array{enabled?: bool, provider: class-string<ServiceProvider>}> $modules */
        $modules = config('modules', []);

        $providers = [];

        foreach ($modules as $module) {
            if (($module['enabled'] ?? false) === true) {
                $providers[] = $module['provider'];
            }
        }

        return $providers;
    }
}
