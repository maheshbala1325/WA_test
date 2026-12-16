<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('central')->hasTable('super_admins')) {
            Schema::connection('central')->create('super_admins', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->boolean('is_active')->default(true);
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (! Schema::connection('central')->hasTable('tenants')) {
            Schema::connection('central')->create('tenants', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug', 64)->unique();
                $table->string('database', 100)->unique();
                $table->string('status', 32)->default('active')->index();
                $table->string('timezone', 64)->default('Asia/Kolkata');
                $table->string('currency', 16)->default('INR');
                $table->json('enabled_modules')->nullable();
                $table->unsignedInteger('max_users')->nullable();
                $table->unsignedInteger('max_customers')->nullable();
                $table->string('whatsapp_phone_number_id', 100)->nullable()->unique();
                $table->string('whatsapp_business_account_id', 100)->nullable();
                $table->text('whatsapp_access_token')->nullable();
                $table->string('whatsapp_verify_token', 128)->nullable();
                $table->text('whatsapp_app_secret')->nullable();
                $table->string('whatsapp_api_version', 32)->default('v21.0');
                $table->boolean('whatsapp_auto_create_lead')->default(true);
                $table->timestamp('provisioned_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::connection('central')->hasTable('tenant_domains')) {
            Schema::connection('central')->create('tenant_domains', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')
                    ->constrained('tenants')
                    ->cascadeOnDelete();
                $table->string('domain')->unique();
                $table->boolean('is_primary')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('tenant_domains');
        Schema::connection('central')->dropIfExists('tenants');
        Schema::connection('central')->dropIfExists('super_admins');
    }
};
