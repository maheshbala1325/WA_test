<?php

namespace App\Console\Commands;

use App\Models\SuperAdmin;
use Illuminate\Console\Command;

class SuperAdminCreateCommand extends Command
{
    protected $signature = 'super-admin:create {--name=Super Admin} {--email=superadmin@example.com} {--password=superadmin123}';

    protected $description = 'Create or update a central Super Admin account';

    public function handle(): int
    {
        $admin = SuperAdmin::updateOrCreate(
            ['email' => strtolower(trim((string) $this->option('email')))],
            [
                'name' => trim((string) $this->option('name')),
                'password' => (string) $this->option('password'),
                'is_active' => true,
            ]
        );

        $this->info("Super Admin ready: {$admin->email}");

        return self::SUCCESS;
    }
}
