<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('lead_sources')) {
            $source = DB::table('lead_sources')->where('name', 'Auura App')->first();

            if (! $source) {
                DB::table('lead_sources')->insert([
                    'name' => 'Auura App',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op to preserve data integrity
    }
};
