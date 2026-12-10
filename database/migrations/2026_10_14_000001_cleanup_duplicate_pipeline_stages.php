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
        DB::transaction(function () {
            // Pipeline-specific stage mapping: [pipeline_name => [old_code_or_name => target_code]]
            $remapConfig = [
                'Chits' => [
                    'remaps' => [
                        'follow-up' => 'assigned-to-agents',
                        'prospect' => 'callback-request',
                        'negotiation' => 'followups',
                    ],
                    'remove_codes' => ['follow-up', 'prospect', 'negotiation'],
                ],
                'Loans' => [
                    'remaps' => [
                        'follow-up' => 'assigned-to-agents',
                        'prospect' => 'documentsrequirements-gathering',
                        'negotiation' => 'followups',
                    ],
                    'remove_codes' => ['follow-up', 'prospect', 'negotiation'],
                ],
                'Insurance' => [
                    'remaps' => [
                        'follow-up' => 'assigned-to-agents',
                        'prospect' => 'documentsrequirements-gathering',
                        'negotiation' => 'assigned-to-partners',
                    ],
                    'remove_codes' => ['follow-up', 'prospect', 'negotiation'],
                ],
            ];

            foreach ($remapConfig as $pipelineName => $config) {
                $pipeline = DB::table('lead_pipelines')->where('name', $pipelineName)->first();
                if (! $pipeline) {
                    continue;
                }

                foreach ($config['remaps'] as $oldCode => $newCode) {
                    $oldStage = DB::table('lead_pipeline_stages')
                        ->where('lead_pipeline_id', $pipeline->id)
                        ->where('code', $oldCode)
                        ->first();

                    $newStage = DB::table('lead_pipeline_stages')
                        ->where('lead_pipeline_id', $pipeline->id)
                        ->where('code', $newCode)
                        ->first();

                    if ($oldStage && $newStage) {
                        // 1. Move any leads from oldStage to newStage
                        DB::table('leads')
                            ->where('lead_pipeline_stage_id', $oldStage->id)
                            ->update(['lead_pipeline_stage_id' => $newStage->id]);

                        // 2. Update lead_stage_ledgers
                        DB::table('lead_stage_ledgers')
                            ->where('current_stage_id', $oldStage->id)
                            ->update(['current_stage_id' => $newStage->id]);

                        DB::table('lead_stage_ledgers')
                            ->where('previous_stage_id', $oldStage->id)
                            ->update(['previous_stage_id' => $newStage->id]);
                    }
                }

                // 3. Delete the leftover duplicate stages
                DB::table('lead_pipeline_stages')
                    ->where('lead_pipeline_id', $pipeline->id)
                    ->whereIn('code', $config['remove_codes'])
                    ->delete();
            }

            // Also normalize Default Pipeline stage sort orders
            $defaultPipeline = DB::table('lead_pipelines')->where('id', 1)->first();
            if ($defaultPipeline) {
                $defaultStageOrder = [
                    'new' => 1,
                    'follow-up' => 2,
                    'prospect' => 3,
                    'negotiation' => 4,
                    'won' => 5,
                    'lost' => 6,
                    'existing-customers-enquiry' => 7,
                ];

                foreach ($defaultStageOrder as $code => $order) {
                    DB::table('lead_pipeline_stages')
                        ->where('lead_pipeline_id', $defaultPipeline->id)
                        ->where('code', $code)
                        ->update(['sort_order' => $order]);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe down: stages were duplicates and leads were moved to canonical stages.
    }
};
