<?php

namespace Webkul\WhatsAppBroadcast\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class WhatsAppBroadcastServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/menu.php', 'menu.admin');
        $this->mergeConfigFrom(__DIR__.'/../Config/acl.php', 'acl');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'whatsapp_broadcast');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'whatsapp_broadcast');

        $this->registerRoutes();

        $this->app->register(ModuleServiceProvider::class);
    }

    /**
     * Load package routes.
     */
    protected function registerRoutes(): void
    {
        Route::group([
            'middleware' => ['web', 'admin_locale', 'user'],
            'prefix' => config('app.admin_path', 'admin'),
        ], function () {
            $this->loadRoutesFrom(__DIR__.'/../Routes/admin.php');
        });
    }
}
