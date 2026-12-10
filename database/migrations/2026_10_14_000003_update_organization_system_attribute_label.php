<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('attributes')
            ->where('code', 'organization_id')
            ->where('entity_type', 'persons')
            ->update([
                'name' => 'Organization (Partner/Agency name)',
                'updated_at' => now(),
            ]);

        DB::table('attributes')
            ->where('code', 'name')
            ->where('entity_type', 'organizations')
            ->update([
                'name' => 'Organization Name (Partner/Agency name)',
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('attributes')
            ->where('code', 'organization_id')
            ->where('entity_type', 'persons')
            ->update([
                'name' => 'Organization',
                'updated_at' => now(),
            ]);

        DB::table('attributes')
            ->where('code', 'name')
            ->where('entity_type', 'organizations')
            ->update([
                'name' => 'Name',
                'updated_at' => now(),
            ]);
    }
};
