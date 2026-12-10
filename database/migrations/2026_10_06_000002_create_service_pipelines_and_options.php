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
        $pipelines = ['Chits', 'Loans', 'Insurance'];

        $defaultStages = [
            ['code' => 'new', 'name' => 'New', 'probability' => 100, 'sort_order' => 1],
            ['code' => 'follow-up', 'name' => 'Follow Up', 'probability' => 100, 'sort_order' => 2],
            ['code' => 'prospect', 'name' => 'Prospect', 'probability' => 100, 'sort_order' => 3],
            ['code' => 'negotiation', 'name' => 'Negotiation', 'probability' => 100, 'sort_order' => 4],
            ['code' => 'won', 'name' => 'Won', 'probability' => 100, 'sort_order' => 5],
            ['code' => 'lost', 'name' => 'Lost', 'probability' => 0, 'sort_order' => 6],
        ];

        foreach ($pipelines as $pipelineName) {
            $existing = DB::table('lead_pipelines')->where('name', $pipelineName)->first();

            if (! $existing) {
                $pipelineId = DB::table('lead_pipelines')->insertGetId([
                    'name' => $pipelineName,
                    'is_default' => 0,
                    'won_value_label' => 'Won Value',
                    'won_date_label' => 'Closed At',
                    'lost_reason_label' => 'Lost Reason',
                    'lost_date_label' => 'Closed At',
                    'rotten_days' => 30,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($defaultStages as $stage) {
                    DB::table('lead_pipeline_stages')->insert([
                        'lead_pipeline_id' => $pipelineId,
                        'code' => $stage['code'],
                        'name' => $stage['name'],
                        'probability' => $stage['probability'],
                        'sort_order' => $stage['sort_order'],
                    ]);
                }
            }
        }

        // Add 'Gold Loan' option to loan_type attribute if not present
        if (Schema::hasTable('attributes') && Schema::hasTable('attribute_options')) {
            $loanTypeAttr = DB::table('attributes')
                ->where('code', 'loan_type')
                ->where('entity_type', 'leads')
                ->first();

            if ($loanTypeAttr) {
                $goldLoanExists = DB::table('attribute_options')
                    ->where('attribute_id', $loanTypeAttr->id)
                    ->where('name', 'Gold Loan')
                    ->exists();

                if (! $goldLoanExists) {
                    $maxOrder = DB::table('attribute_options')
                        ->where('attribute_id', $loanTypeAttr->id)
                        ->max('sort_order') ?? 4;

                    DB::table('attribute_options')->insert([
                        'attribute_id' => $loanTypeAttr->id,
                        'name' => 'Gold Loan',
                        'sort_order' => $maxOrder + 1,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe down migration: leave data intact to prevent accidental lead/stage deletion
    }
};
