<?php

namespace Webkul\Lead\Providers;

use Barryvdh\Debugbar\Facades\Debugbar;
use DebugBar\DataCollector\MessagesCollector;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Webkul\Lead\Listeners\AuuraLeadWonListener;
use Webkul\Lead\Services\ExternalApiTracker;

class LeadServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot(Router $router)
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        Event::listen('lead.create.after', [AuuraLeadWonListener::class, 'handle']);
        Event::listen('lead.update.after', [AuuraLeadWonListener::class, 'handle']);

        if (class_exists(Debugbar::class) && $this->app->bound('debugbar')) {
            $debugbar = $this->app->make('debugbar');
            if (method_exists($debugbar, 'addCollector') && ! $debugbar->hasCollector('auura_api')) {
                $debugbar->addCollector(new MessagesCollector('auura_api'));
            }
        }
    }

    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(ExternalApiTracker::class, fn () => new ExternalApiTracker);
    }
}
