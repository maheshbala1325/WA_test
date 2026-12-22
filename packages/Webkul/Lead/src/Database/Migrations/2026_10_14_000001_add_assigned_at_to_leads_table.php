<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('leads', 'assigned_at')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->timestamp('assigned_at')->nullable()->after('user_id')->index();
            });
        }

        // Backfill assigned_at from the latest "Updated Sales Agent" activity
        DB::statement("
            UPDATE leads l
            JOIN (
                SELECT la.lead_id, MAX(a.created_at) as last_assigned_at
                FROM activities a
                JOIN lead_activities la ON a.id = la.activity_id
                WHERE a.title IN ('Updated Sales Agent', 'Updated Auura Agent')
                GROUP BY la.lead_id
            ) act ON l.id = act.lead_id
            SET l.assigned_at = act.last_assigned_at
            WHERE l.user_id IS NOT NULL
        ");

        // For any remaining assigned leads that don't have an activity record, fallback to created_at
        DB::statement('
            UPDATE leads
            SET assigned_at = created_at
            WHERE user_id IS NOT NULL AND assigned_at IS NULL
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('leads', 'assigned_at')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->dropColumn('assigned_at');
            });
        }
    }
};
