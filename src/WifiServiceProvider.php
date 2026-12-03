<?php

namespace Nawasara\Wifi;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\Finder\Finder;

class WifiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/nawasara-wifi.php', 'nawasara-wifi');
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/portal.php');
        $this->registerVaultGroup();
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'nawasara-wifi');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Guarded — view:cache crash kalau path component tidak ada.
        if (is_dir(__DIR__.'/../resources/views/components')) {
            Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'nawasara-wifi');
        }

        $this->registerLivewire();
        $this->registerApiScopes();
        $this->registerApiRoutes();
    }

    /**
     * Group Vault `wifi-sso` didaftarkan dari sini, bukan di config
     * nawasara-vault, supaya spike ini cukup satu rilis paket. boot() berjalan
     * setelah semua register(), jadi config vault sudah ter-merge.
     */
    protected function registerVaultGroup(): void
    {
        if (config()->has('nawasara-vault.groups.wifi-sso')) {
            return;
        }

        config()->set('nawasara-vault.groups.wifi-sso', [
            'label' => 'WiFi: Login SSO Warga',
            'icon' => 'lucide-wifi',
            'test' => \Nawasara\Wifi\Services\Sso\OidcClient::class.'@testConnection',
            'fields' => [
                'client_id' => ['label' => 'Client ID', 'type' => 'text', 'placeholder' => 'wifi-portal'],
                'client_secret' => ['label' => 'Client Secret', 'type' => 'password'],
                'router_token' => ['label' => 'Token Router', 'type' => 'password'],
            ],
        ]);
    }

    /**
     * Mount route API ke prefix /api/v1/wifi. Cuma jalan kalau nawasara/api
     * terpasang.
     */
    public function registerApiRoutes(): void
    {
        if (! class_exists(\Nawasara\Api\ApiServiceProvider::class)) {
            return;
        }

        $prefix = (string) config('nawasara-api.route.prefix', 'api/v1').'/wifi';

        Route::prefix($prefix)
            ->middleware(['api', 'api.auth', 'api.log'])
            ->name('nawasara-api.wifi.')
            ->group(__DIR__.'/../routes/api.php');

        // Rute aplikasi warga — JWT realm warga, bukan token sistem.
        Route::prefix((string) config('nawasara-api.route.prefix', 'api/v1').'/citizen/wifi')
            ->middleware(['api', 'api.citizen', 'throttle:nawasara-citizen'])
            ->name('nawasara-api.citizen.wifi.')
            ->group(__DIR__.'/../routes/citizen.php');
    }

    /**
     * Register API scope ke nawasara/api scope registry. Guard `class_exists`
     * supaya package tetap jalan kalau nawasara/api tidak ter-install.
     */
    public function registerApiScopes(): void
    {
        if (! class_exists(\Nawasara\Api\Support\ScopeRegistry::class)) {
            return;
        }

        $registry = $this->app->make(\Nawasara\Api\Support\ScopeRegistry::class);

        $registry->register(
            'wifi.point.read',
            'List + detail titik WiFi publik (nama, lokasi, koordinat, status). Untuk plot di peta aplikasi lain.',
        );
    }

    public function registerLivewire(): void
    {
        $namespace = 'Nawasara\\Wifi\\Livewire';
        $basePath = __DIR__.'/Livewire';

        if (! is_dir($basePath)) {
            return;
        }

        $finder = new Finder();
        $finder->files()->in($basePath)->name('*.php');

        foreach ($finder as $file) {
            $relativePath = str_replace('/', '\\', $file->getRelativePathname());
            $class = $namespace.'\\'.Str::beforeLast($relativePath, '.php');

            if (class_exists($class)) {
                $alias = 'nawasara-wifi.'.
                    Str::of($relativePath)
                        ->replace('.php', '')
                        ->replace('\\', '.')
                        ->replace('/', '.')
                        ->explode('.')
                        ->map(fn ($segment) => Str::kebab($segment))
                        ->join('.');

                Livewire::component($alias, $class);
            }
        }
    }
}
