<?php

namespace Webkul\VoIP\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Webkul\Core\ViewRenderEventManager;

class VoIPServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/voip.php', 'voip');
        $this->mergeConfigFrom(__DIR__.'/../Config/menu.php', 'menu.admin');
        $this->mergeConfigFrom(__DIR__.'/../Config/acl.php', 'acl');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        $this->loadTranslationsFrom(__DIR__.'/../Resources/lang', 'voip');

        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'voip');

        $this->registerRoutes();

        $this->app->register(ModuleServiceProvider::class);

        $this->publishes([
            __DIR__.'/../Config/voip.php' => config_path('voip.php'),
        ], 'voip-config');

        // Automatically inject the Call Action button on Lead details view
        Event::listen('admin.leads.view.actions.after', function ($viewRenderEventManager) {
            if ($viewRenderEventManager instanceof ViewRenderEventManager) {
                $viewRenderEventManager->addTemplate('voip::leads.call-action');
            }
        });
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

        Route::group(['middleware' => ['api']], function () {
            $this->loadRoutesFrom(__DIR__.'/../Routes/api.php');
        });
    }
}
