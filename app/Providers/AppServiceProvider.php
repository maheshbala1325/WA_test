<?php

namespace App\Providers;

use App\Mail\BrevoApiTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production' || env('APP_ENV') === 'production' || str_contains((string) env('APP_URL', ''), 'https://')) {
            URL::forceScheme('https');
            request()->server->set('HTTPS', 'on');
        }

        $this->app->booted(function () {
            foreach (['menu.admin', 'acl'] as $group) {
                $items = collect(config($group))->filter(fn (array $item) =>
                    in_array($item['key'], ['whatsapp', 'whatsapp_broadcast', 'customer_database', 'settings', 'settings.user', 'configuration'], true)
                    || str_starts_with($item['key'], 'whatsapp.')
                    || str_starts_with($item['key'], 'whatsapp_broadcast.')
                    || str_starts_with($item['key'], 'customer_database.')
                    || str_starts_with($item['key'], 'settings.user.')
                    || str_starts_with($item['key'], 'configuration.')
                );
                config([$group => $items->values()->all()]);
            }
        });

        Mail::extend('brevo', function () {
            return new BrevoApiTransport;
        });
    }
}
