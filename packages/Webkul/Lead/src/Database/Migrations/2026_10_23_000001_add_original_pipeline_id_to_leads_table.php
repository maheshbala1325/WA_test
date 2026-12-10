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
        if (! Schema::hasColumn('leads', 'original_pipeline_id')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->integer('original_pipeline_id')->unsigned()->nullable()->after('lead_pipeline_id')->index();
                $table->foreign('original_pipeline_id')->references('id')->on('lead_pipelines')->onDelete('set null');
            });
        }

        // Backfill original_pipeline_id from earliest lead_stage_ledgers if available
        try {
            DB::statement('
                UPDATE leads l
                JOIN (
                    SELECT lead_id, MIN(id) as first_ledger_id
                    FROM lead_stage_ledgers
                    GROUP BY lead_id
                ) first_l ON l.id = first_l.lead_id
                JOIN lead_stage_ledgers lsl ON lsl.id = first_l.first_ledger_id
                SET l.original_pipeline_id = lsl.lead_pipeline_id
                WHERE lsl.lead_pipeline_id IS NOT NULL
            ');
        } catch (Throwable $e) {
            // Ignore if lead_stage_ledgers table or columns differ
        }

        // For any remaining leads without original_pipeline_id, backfill from lead_pipeline_id
        DB::statement('
            UPDATE leads
            SET original_pipeline_id = lead_pipeline_id
            WHERE original_pipeline_id IS NULL AND lead_pipeline_id IS NOT NULL
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('leads', 'original_pipeline_id')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->dropForeign(['original_pipeline_id']);
                $table->dropColumn('original_pipeline_id');
            });
        }
    }
};
