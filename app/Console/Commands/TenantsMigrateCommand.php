<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TenantProvisioner;
use Illuminate\Console\Command;

class TenantsMigrateCommand extends Command
{
    protected $signature = 'tenants:migrate {--tenant= : Optional tenant slug to migrate}';

    protected $description = 'Run pending migrations across all provisioned tenant databases';

    public function handle(TenantProvisioner $provisioner): int
    {
        $query = Tenant::query()->orderBy('id');

        if ($slug = $this->option('tenant')) {
            $query->where('slug', $slug);
        }

        $tenants = $query->get();

        if ($tenants->isEmpty()) {
            $this->info('No tenants found.');

            return self::SUCCESS;
        }

        foreach ($tenants as $tenant) {
            $this->info("Migrating tenant [{$tenant->slug}] ({$tenant->database})...");

            try {
                $output = $provisioner->migrateTenant($tenant);
                $this->line(trim($output) ?: 'Nothing to migrate.');
            } catch (\Throwable $e) {
                $this->error("Failed for {$tenant->slug}: {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        $this->info('All tenant migrations completed.');

        return self::SUCCESS;
    }
}
