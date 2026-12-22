<?php

namespace App\Providers;

use App\Mail\BrevoApiTransport;
use App\Services\TenancyManager;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Webkul\User\Models\User;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenancyManager::class);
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
                    in_array($item['key'], ['whatsapp_dashboard', 'whatsapp', 'whatsapp_broadcast', 'whatsapp_templates', 'customer_database', 'settings', 'settings.user', 'configuration'], true)
                    || str_starts_with($item['key'], 'whatsapp_dashboard.')
                    || str_starts_with($item['key'], 'whatsapp.')
                    || str_starts_with($item['key'], 'whatsapp_broadcast.')
                    || str_starts_with($item['key'], 'whatsapp_templates.')
                    || str_starts_with($item['key'], 'customer_database.')
                    || str_starts_with($item['key'], 'settings.user.')
                    || str_starts_with($item['key'], 'configuration.')
                );
                config([$group => $items->values()->all()]);
            }
        });

        Queue::createPayloadUsing(function () {
            $tenant = app(TenancyManager::class)->tenant();

            return $tenant ? ['tenant_id' => $tenant->id] : [];
        });

        Queue::before(function (JobProcessing $event) {
            $tenantId = $event->job->payload()['tenant_id'] ?? null;

            if ($tenantId) {
                $tenancy = app(TenancyManager::class);
                $tenant = $tenancy->resolveTenantById($tenantId);

                if ($tenant) {
                    $tenancy->initialize($tenant);
                }
            }
        });

        Queue::after(function (JobProcessed $event) {
            if (! empty($event->job->payload()['tenant_id'])) {
                app(TenancyManager::class)->end();
            }
        });

        Queue::failing(function (JobFailed $event) {
            if (! empty($event->job->payload()['tenant_id'])) {
                app(TenancyManager::class)->end();
            }
        });

        User::creating(function () {
            $tenant = app(TenancyManager::class)->tenant();

            if ($tenant && $tenant->max_users && User::count() >= $tenant->max_users) {
                throw ValidationException::withMessages([
                    'email' => ["User limit reached ({$tenant->max_users} max users for this workspace)."],
                ]);
            }
        });

        Mail::extend('brevo', function () {
            return new BrevoApiTransport;
        });
    }
}
