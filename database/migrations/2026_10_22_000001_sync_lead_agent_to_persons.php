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
        $tablePrefix = DB::getTablePrefix();

        // Sync agent ownership and assigned_at from active leads to unassigned contact persons
        DB::statement("
            UPDATE {$tablePrefix}persons p
            INNER JOIN (
                SELECT l.person_id, l.user_id, l.assigned_at
                FROM {$tablePrefix}leads l
                INNER JOIN {$tablePrefix}lead_pipeline_stages s ON l.lead_pipeline_stage_id = s.id
                WHERE l.user_id IS NOT NULL 
                  AND l.person_id IS NOT NULL
                  AND s.code NOT IN ('won', 'lost')
                ORDER BY l.updated_at DESC
            ) latest_lead ON p.id = latest_lead.person_id
            SET p.user_id = latest_lead.user_id,
                p.assigned_at = COALESCE(latest_lead.assigned_at, NOW())
            WHERE p.user_id IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op to preserve customer data
    }
};
