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
            $sourceId = DB::table('lead_sources')->where('name', 'Upload')->value('id');

            if (! $sourceId) {
                $sourceId = DB::table('lead_sources')->insertGetId([
                    'name' => 'Upload',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if (Schema::hasTable('leads') && Schema::hasColumn('leads', 'import_batch_id') && Schema::hasColumn('leads', 'lead_source_id')) {
                DB::table('leads')
                    ->whereNotNull('import_batch_id')
                    ->whereNull('lead_source_id')
                    ->update([
                        'lead_source_id' => $sourceId,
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
