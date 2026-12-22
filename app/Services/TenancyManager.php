<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Webkul\WhatsApp\Services\WhatsAppMediaService;
use Webkul\WhatsApp\Services\WhatsAppService;

class TenancyManager
{
    protected ?Tenant $currentTenant = null;

    protected ?array $baseSnapshot = null;

    public function tenant(): ?Tenant
    {
        return $this->currentTenant;
    }

    public function check(): bool
    {
        return $this->currentTenant !== null;
    }

    public function isCentralHost(string $host): bool
    {
        $normalized = strtolower(trim($host));

        return in_array($normalized, config('tenancy.central_domains', []), true);
    }

    public function resolveTenantByHost(string $host): ?Tenant
    {
        $normalized = strtolower(trim($host));

        $domainRecord = TenantDomain::with('tenant')
            ->where('domain', $normalized)
            ->first();

        if ($domainRecord?->tenant) {
            return $domainRecord->tenant;
        }

        if (str_ends_with($normalized, '.localhost')) {
            $slug = substr($normalized, 0, -strlen('.localhost'));

            if ($slug !== '' && ! str_contains($slug, '.')) {
                return Tenant::with('domains')->where('slug', $slug)->first();
            }
        }

        return null;
    }

    public function resolveTenantById(int|string $tenantId): ?Tenant
    {
        return Tenant::with('domains')->find($tenantId);
    }

    public function initialize(Tenant $tenant, ?Request $request = null): void
    {
        $this->captureBaseSnapshot();

        $this->currentTenant = $tenant;

        // 1. Switch MySQL default connection to tenant database
        Config::set('database.connections.mysql.database', $tenant->database);
        DB::purge('mysql');
        DB::reconnect('mysql');
        DB::setDefaultConnection('mysql');

        // 2. Isolate cache & file sessions per tenant
        Config::set('cache.prefix', 'tenant_'.$tenant->slug.'_cache_');
        Cache::forgetDriver(config('cache.default'));

        $sessionDir = storage_path('framework/sessions/tenants/'.$tenant->slug);
        if (! is_dir($sessionDir)) {
            File::makeDirectory($sessionDir, 0755, true, true);
        }

        Config::set('session.cookie', 'wa_test_'.$tenant->slug.'_session');
        Config::set('session.files', $sessionDir);

        // 3. Scope URL, branding, timezone, currency
        $origin = $request ? $request->getSchemeAndHttpHost() : $this->buildTenantOrigin($tenant);
        if ($origin !== '') {
            Config::set('app.url', $origin);
            URL::forceRootUrl($origin);
        }

        Config::set('app.name', $tenant->name);
        $timezone = $tenant->timezone ?: 'Asia/Kolkata';
        Config::set('app.timezone', $timezone);
        date_default_timezone_set($timezone);
        Config::set('app.currency', $tenant->currency ?: 'INR');

        // 4. Scope local & public storage per tenant
        $publicRoot = storage_path('app/public/tenants/'.$tenant->slug);
        $localRoot = storage_path('app/tenants/'.$tenant->slug);
        File::ensureDirectoryExists($publicRoot);
        File::ensureDirectoryExists($localRoot);

        Config::set('filesystems.disks.public.root', $publicRoot);
        if ($origin !== '') {
            Config::set('filesystems.disks.public.url', $origin.'/storage/tenants/'.$tenant->slug);
        }
        Config::set('filesystems.disks.local.root', $localRoot);
        Storage::forgetDisk(['public', 'local']);

        // 5. Apply tenant WhatsApp credentials & reset service singletons
        Config::set('whatsapp.phone_number_id', $tenant->whatsapp_phone_number_id);
        Config::set('whatsapp.business_account_id', $tenant->whatsapp_business_account_id);
        Config::set('whatsapp.access_token', $tenant->whatsapp_access_token);
        Config::set('whatsapp.verify_token', $tenant->whatsapp_verify_token);
        Config::set('whatsapp.app_secret', $tenant->whatsapp_app_secret);
        Config::set('whatsapp.api_version', $tenant->whatsapp_api_version ?: 'v21.0');
        Config::set('whatsapp.auto_create_lead', (bool) $tenant->whatsapp_auto_create_lead);

        app()->forgetInstance(WhatsAppService::class);
        app()->forgetInstance(WhatsAppMediaService::class);

        // 6. Apply tenant-enabled module filtering on menu & ACL
        $this->applyModuleFilter($tenant->enabled_modules);
    }

    public function end(): void
    {
        if (! $this->baseSnapshot) {
            $this->currentTenant = null;

            return;
        }

        $snap = $this->baseSnapshot;

        Config::set('database.connections.mysql.database', $snap['mysql_database']);
        DB::purge('mysql');
        DB::reconnect('mysql');
        DB::setDefaultConnection('mysql');

        Config::set('cache.prefix', $snap['cache_prefix']);
        Cache::forgetDriver(config('cache.default'));

        Config::set('session.cookie', $snap['session_cookie']);
        Config::set('session.files', $snap['session_files']);

        Config::set('app.url', $snap['app_url']);
        URL::forceRootUrl(null);
        Config::set('app.name', $snap['app_name']);
        Config::set('app.timezone', $snap['app_timezone']);
        date_default_timezone_set($snap['app_timezone']);
        Config::set('app.currency', $snap['app_currency']);

        Config::set('filesystems.disks.public.root', $snap['public_root']);
        Config::set('filesystems.disks.public.url', $snap['public_url']);
        Config::set('filesystems.disks.local.root', $snap['local_root']);
        Storage::forgetDisk(['public', 'local']);

        Config::set('whatsapp', $snap['whatsapp']);
        app()->forgetInstance(WhatsAppService::class);
        app()->forgetInstance(WhatsAppMediaService::class);

        Config::set('menu.admin', $snap['menu_admin']);
        Config::set('acl', $snap['acl']);
        app()->forgetInstance('menu');
        app()->forgetInstance('acl');
        app()->forgetInstance('bouncer');

        $this->currentTenant = null;
    }

    protected function captureBaseSnapshot(): void
    {
        if ($this->baseSnapshot !== null) {
            return;
        }

        $this->baseSnapshot = [
            'mysql_database' => config('database.connections.mysql.database'),
            'cache_prefix' => config('cache.prefix'),
            'session_cookie' => config('session.cookie'),
            'session_files' => config('session.files'),
            'app_url' => config('app.url'),
            'app_name' => config('app.name'),
            'app_timezone' => config('app.timezone'),
            'app_currency' => config('app.currency'),
            'public_root' => config('filesystems.disks.public.root'),
            'public_url' => config('filesystems.disks.public.url'),
            'local_root' => config('filesystems.disks.local.root'),
            'whatsapp' => config('whatsapp'),
            'menu_admin' => config('menu.admin', []),
            'acl' => config('acl', []),
        ];
    }

    protected function applyModuleFilter(?array $enabledModules): void
    {
        $baseMenu = $this->baseSnapshot['menu_admin'] ?? config('menu.admin', []);
        $baseAcl = $this->baseSnapshot['acl'] ?? config('acl', []);

        $allowedTopLevel = array_values(array_unique(array_merge(
            $enabledModules && count($enabledModules) > 0
                ? $enabledModules
                : array_keys(config('tenancy.available_modules', [])),
            ['whatsapp_dashboard', 'settings', 'settings.user', 'configuration']
        )));

        $filter = fn (array $items) => collect($items)->filter(function (array $item) use ($allowedTopLevel) {
            $key = (string) ($item['key'] ?? '');

            foreach ($allowedTopLevel as $prefix) {
                if ($key === $prefix || str_starts_with($key, $prefix.'.')) {
                    return true;
                }
            }

            return false;
        })->values()->all();

        Config::set('menu.admin', $filter($baseMenu));
        Config::set('acl', $filter($baseAcl));

        app()->forgetInstance('menu');
        app()->forgetInstance('acl');
        app()->forgetInstance('bouncer');
    }

    protected function buildTenantOrigin(Tenant $tenant): string
    {
        $domain = $tenant->primaryDomain()?->domain;

        if (! $domain) {
            return '';
        }

        $parsed = parse_url((string) ($this->baseSnapshot['app_url'] ?? config('app.url')));
        $scheme = $parsed['scheme'] ?? 'http';
        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';

        return "{$scheme}://{$domain}{$port}";
    }
}
