<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection('central')->hasTable('tenants')) {
            return;
        }

        $indexes = DB::connection('central')->select("SHOW INDEX FROM `tenants` WHERE Column_name = 'whatsapp_verify_token' AND Non_unique = 0");

        if (empty($indexes)) {
            Schema::connection('central')->table('tenants', function (Blueprint $table) {
                $table->unique('whatsapp_verify_token', 'tenants_whatsapp_verify_token_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('central')->hasTable('tenants')) {
            Schema::connection('central')->table('tenants', function (Blueprint $table) {
                $table->dropUnique('tenants_whatsapp_verify_token_unique');
            });
        }
    }
};
