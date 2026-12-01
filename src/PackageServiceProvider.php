<?php
namespace HoangPhamDev\SimpleAdminGenerator;

use HoangPhamDev\SimpleAdminGenerator\Console\GenerateControllerCommand;
use HoangPhamDev\SimpleAdminGenerator\Console\GenerateHomeControllerCommand;
use HoangPhamDev\SimpleAdminGenerator\Console\GenerateUiCommand;
use HoangPhamDev\SimpleAdminGenerator\Console\GenerateCrudCommand;
use HoangPhamDev\SimpleAdminGenerator\Console\InstallCommand;
use HoangPhamDev\SimpleAdminGenerator\Console\PruneNotificationsCommand;
use HoangPhamDev\SimpleAdminGenerator\Console\SeedAdminCommand;
use HoangPhamDev\SimpleAdminGenerator\Console\SeedMenuCommand;
use HoangPhamDev\SimpleAdminGenerator\Console\SyncMenuFromJsonCommand;
use HoangPhamDev\SimpleAdminGenerator\Http\Middleware\AuthAdmin;
use HoangPhamDev\SimpleAdminGenerator\Http\Middleware\RequireSuperUser;
use HoangPhamDev\SimpleAdminGenerator\Services\AdminMenuManager;
use HoangPhamDev\SimpleAdminGenerator\Services\LoginCaptcha;
use HoangPhamDev\SimpleAdminGenerator\Services\RecaptchaV3;
use HoangPhamDev\SimpleAdminGenerator\Services\Turnstile;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Blade;

class PackageServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/config.php', 'sag');

        $this->app->bind(LoginCaptcha::class, function ($app): LoginCaptcha {
            $provider = config('sag.login_captcha_provider');
            $implementation = match ($provider) {
                'recaptcha' => RecaptchaV3::class,
                'turnstile' => Turnstile::class,
                default => throw new \InvalidArgumentException(
                    'SAG_LOGIN_CAPTCHA_PROVIDER must be recaptcha or turnstile when login CAPTCHA is enabled.'
                ),
            };

            foreach (['site_key', 'secret_key'] as $key) {
                $value = config("sag.{$provider}.{$key}");
                if (!is_string($value) || trim($value) === '') {
                    $variable = 'SAG_'.strtoupper($provider.'_'.$key);
                    throw new \InvalidArgumentException("{$variable} must be configured for login CAPTCHA.");
                }
            }

            return $app->make($implementation);
        });
    }

    public function boot()
    {
        Route::group($this->routeConfiguration(), function () {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        });
        $this->loadViewsFrom(__DIR__.'/resources/views', 'sag');
        // Files in resources/views/components/sag-form are available as
        // <x-sag-form.*>. App components with the same path take precedence.
        Blade::anonymousComponentPath(__DIR__.'/resources/views/components');
        if ($this->app->runningInConsole()) {
            // Publish the package configuration to the host application.
            $this->publishes([
                __DIR__.'/../config/config.php' => config_path('sag.php'),
            ], 'sag-config');

            // Publish assets
            $this->publishes([
                __DIR__.'/resources/assets' => public_path('sag'),
            ], 'assets');

            $this->publishes([
                __DIR__.'/../stubs/public/plugins/jstree' => public_path('sag/plugins/jstree'),
            ], ['assets', 'sag-menu-assets']);

            $this->publishes([
                __DIR__.'/resources/views/components/sag-form' => resource_path('views/components/sag-form'),
            ], 'sag-form-components');

            $this->publishes([
                __DIR__.'/resources/views/layouts' => resource_path('views/vendor/sag/layouts'),
            ], 'sag-layouts');
        }
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('admin', AuthAdmin::class);
        $router->aliasMiddleware('sag.super_user', RequireSuperUser::class);

        Config::set('auth.guards.admin', [
            'driver' => 'session',
            'provider' => 'admin',
        ]);
        Config::set('auth.providers.admin', [
            'driver' => 'eloquent',
            'model' => \HoangPhamDev\SimpleAdminGenerator\Models\Admin::class,
        ]);

        View::composer(['sag.layouts.sidebar', 'sag::layouts.sidebar'], function ($view) {
            $view->with(
                'sagMenuItems',
                $this->app->make(AdminMenuManager::class)->sidebarTree()
            );
        });

        $this->consoleConfiguration();
    }



    protected function routeConfiguration(): array
    {
        return [
            'prefix' => config('sag.prefix', 'admin'),
            'middleware' => config('sag.middleware', ['web']),
        ];
    }

    protected function consoleConfiguration(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \HoangPhamDev\SimpleAdminGenerator\Console\GenerateSearchProviderCommand::class,
                InstallCommand::class,
                PruneNotificationsCommand::class,
                GenerateControllerCommand::class,
                GenerateUiCommand::class,
                GenerateCrudCommand::class,
                GenerateHomeControllerCommand::class,
                SeedAdminCommand::class,
                SeedMenuCommand::class,
                SyncMenuFromJsonCommand::class,
            ]);
        }
    }
}
