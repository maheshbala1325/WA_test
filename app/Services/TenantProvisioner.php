<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Webkul\Installer\Database\Seeders\DatabaseSeeder as KrayinDatabaseSeeder;

class TenantProvisioner
{
    public function __construct(protected TenancyManager $tenancy) {}

    /**
     * Create a tenant record, provision its isolated MySQL database, run migrations & seeders,
     * and set up the tenant's initial Administrator account.
     *
     * @param  array<string, mixed>  $data
     */
    public function provision(array $data): Tenant
    {
        $slug = Str::slug((string) $data['slug']);

        if ($slug === '') {
            throw new RuntimeException('Tenant slug cannot be empty.');
        }

        $dbPrefix = (string) config('tenancy.database_prefix', 'wa_test_tenant_');
        $database = $dbPrefix.str_replace('-', '_', $slug);

        if (! preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
            throw new RuntimeException('Generated database name contains invalid characters.');
        }

        $this->createDatabase($database);

        $domain = strtolower(trim((string) ($data['domain'] ?? ($slug.'.localhost'))));
        $verifyToken = filled($data['whatsapp_verify_token'] ?? null)
            ? trim((string) $data['whatsapp_verify_token'])
            : Str::random(24);

        $tenant = DB::connection('central')->transaction(function () use ($data, $slug, $database, $domain, $verifyToken) {
            $tenant = Tenant::create([
                'name' => trim((string) $data['name']),
                'slug' => $slug,
                'database' => $database,
                'status' => $data['status'] ?? 'active',
                'timezone' => $data['timezone'] ?? 'Asia/Kolkata',
                'currency' => $data['currency'] ?? 'INR',
                'enabled_modules' => $data['enabled_modules'] ?? array_keys(config('tenancy.available_modules', [])),
                'max_users' => filled($data['max_users'] ?? null) ? (int) $data['max_users'] : null,
                'whatsapp_phone_number_id' => filled($data['whatsapp_phone_number_id'] ?? null) ? trim((string) $data['whatsapp_phone_number_id']) : null,
                'whatsapp_business_account_id' => filled($data['whatsapp_business_account_id'] ?? null) ? trim((string) $data['whatsapp_business_account_id']) : null,
                'whatsapp_access_token' => filled($data['whatsapp_access_token'] ?? null) ? trim((string) $data['whatsapp_access_token']) : null,
                'whatsapp_verify_token' => $verifyToken,
                'whatsapp_app_secret' => filled($data['whatsapp_app_secret'] ?? null) ? trim((string) $data['whatsapp_app_secret']) : null,
                'whatsapp_api_version' => filled($data['whatsapp_api_version'] ?? null) ? trim((string) $data['whatsapp_api_version']) : 'v21.0',
                'whatsapp_auto_create_lead' => (bool) ($data['whatsapp_auto_create_lead'] ?? true),
            ]);

            TenantDomain::create([
                'tenant_id' => $tenant->id,
                'domain' => $domain,
                'is_primary' => true,
            ]);

            return $tenant->load('domains');
        });

        try {
            $this->migrateAndSeedTenant(
                $tenant,
                trim((string) $data['admin_name']),
                strtolower(trim((string) $data['admin_email'])),
                (string) $data['admin_password']
            );
        } catch (\Throwable $e) {
            $tenant->update(['last_error' => $e->getMessage()]);

            throw $e;
        }

        return $tenant->fresh('domains');
    }

    /**
     * Run all pending migrations on an existing tenant database.
     */
    public function migrateTenant(Tenant $tenant): string
    {
        $this->tenancy->initialize($tenant);

        try {
            Artisan::call('migrate', [
                '--database' => 'mysql',
                '--force' => true,
            ]);

            $output = Artisan::output();

            $tenant->update([
                'provisioned_at' => $tenant->provisioned_at ?? now(),
                'last_error' => null,
            ]);

            return $output;
        } catch (\Throwable $e) {
            $tenant->update(['last_error' => $e->getMessage()]);

            throw $e;
        } finally {
            $this->tenancy->end();
        }
    }

    /**
     * Permanently delete a tenant: drop its database, delete central records,
     * and clean up tenant-specific media and session folders.
     */
    public function destroy(Tenant $tenant): void
    {
        $database = (string) $tenant->database;
        $slug = (string) $tenant->slug;
        $dbPrefix = (string) config('tenancy.database_prefix', 'wa_test_tenant_');

        if ($database !== '' && $dbPrefix !== '' && str_starts_with($database, $dbPrefix) && preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
            DB::connection('tenant_admin')->statement("DROP DATABASE IF EXISTS `{$database}`");
        }

        DB::connection('central')->transaction(function () use ($tenant) {
            $tenant->domains()->delete();
            $tenant->delete();
        });

        if ($slug !== '' && preg_match('/^[a-z0-9-]+$/', $slug)) {
            foreach ([
                storage_path('app/public/tenants/'.$slug),
                storage_path('app/tenants/'.$slug),
                storage_path('framework/sessions/tenants/'.$slug),
            ] as $dir) {
                if (is_dir($dir)) {
                    File::deleteDirectory($dir);
                }
            }
        }
    }

    /**
     * Fetch the tenant's primary administrator (name and email) directly from the tenant DB.
     *
     * @return array{id: int, name: string, email: string}|null
     */
    public function getPrimaryAdmin(Tenant $tenant): ?array
    {
        return $this->withTenantDb($tenant, function (string $connection) {
            $user = DB::connection($connection)->table('users')
                ->where('id', 1)
                ->first(['id', 'name', 'email'])
                ?? DB::connection($connection)->table('users')
                    ->orderBy('id')
                    ->first(['id', 'name', 'email']);

            if (! $user) {
                return null;
            }

            return [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'email' => (string) $user->email,
            ];
        }, ignoreErrors: true);
    }

    /**
     * Reset the password for the tenant's primary administrator.
     */
    public function resetPrimaryAdminPassword(Tenant $tenant, string $newPassword): void
    {
        $this->withTenantDb($tenant, function (string $connection) use ($newPassword) {
            $user = DB::connection($connection)->table('users')
                ->where('id', 1)
                ->first(['id'])
                ?? DB::connection($connection)->table('users')
                    ->orderBy('id')
                    ->first(['id']);

            if (! $user) {
                throw new RuntimeException('No administrator user found in this tenant database.');
            }

            DB::connection($connection)->table('users')
                ->where('id', $user->id)
                ->update([
                    'password' => Hash::make($newPassword),
                    'updated_at' => now(),
                ]);
        });
    }

    protected function withTenantDb(Tenant $tenant, callable $callback, bool $ignoreErrors = false): mixed
    {
        $connectionName = 'tenant_ops';
        $baseConfig = config('database.connections.mysql');
        $baseConfig['database'] = $tenant->database;

        Config::set("database.connections.{$connectionName}", $baseConfig);
        DB::purge($connectionName);

        try {
            return $callback($connectionName);
        } catch (\Throwable $e) {
            if ($ignoreErrors) {
                return null;
            }

            throw $e;
        } finally {
            DB::purge($connectionName);
        }
    }

    protected function createDatabase(string $database): void
    {
        try {
            DB::connection('tenant_admin')->statement(
                "CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
            );
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'Access denied') || str_contains($e->getMessage(), '1044')) {
                throw new RuntimeException(
                    "MySQL user lacks CREATE DATABASE privilege to create `{$database}`. Grant local DB privileges (e.g. `GRANT ALL PRIVILEGES ON *.* TO 'wa_test_local'@'127.0.0.1'; FLUSH PRIVILEGES;`) or set TENANT_DB_USERNAME / TENANT_DB_PASSWORD in .env.",
                    0,
                    $e
                );
            }

            throw $e;
        }
    }

    protected function migrateAndSeedTenant(
        Tenant $tenant,
        string $adminName,
        string $adminEmail,
        string $adminPassword
    ): void {
        $this->tenancy->initialize($tenant);

        try {
            Artisan::call('migrate', [
                '--database' => 'mysql',
                '--force' => true,
            ]);

            app(KrayinDatabaseSeeder::class)->run([
                'default_locale' => 'en',
                'default_currency' => $tenant->currency ?: 'INR',
            ]);

            DB::connection('mysql')->table('users')->where('id', 1)->update([
                'name' => $adminName,
                'email' => $adminEmail,
                'password' => Hash::make($adminPassword),
                'status' => 1,
                'role_id' => 1,
                'view_permission' => 'global',
                'updated_at' => now(),
            ]);

            $tenant->update([
                'provisioned_at' => now(),
                'last_error' => null,
            ]);
        } finally {
            $this->tenancy->end();
        }
    }
}
