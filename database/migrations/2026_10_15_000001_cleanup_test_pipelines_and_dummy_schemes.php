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
        // 1. Clean up dummy / test products (schemes) that do not exist in Auura Hasura
        $dummyProductIds = [6, 7, 10];
        DB::table('lead_products')->whereIn('product_id', $dummyProductIds)->delete();
        DB::table('attribute_values')->where('entity_type', 'products')->whereIn('entity_id', $dummyProductIds)->delete();
        DB::table('products')->whereIn('id', $dummyProductIds)->delete();

        // Also delete any products with dummy test names if any exist
        $dummyNames = ['Test Chit Scheme 1', 'vijay Scheme', 'New Auura Chit Scheme'];
        $extraDummyIds = DB::table('products')->whereIn('name', $dummyNames)->pluck('id')->toArray();
        if (! empty($extraDummyIds)) {
            DB::table('lead_products')->whereIn('product_id', $extraDummyIds)->delete();
            DB::table('attribute_values')->where('entity_type', 'products')->whereIn('entity_id', $extraDummyIds)->delete();
            DB::table('products')->whereIn('id', $extraDummyIds)->delete();
        }

        // 2. Resolve target real pipeline IDs
        $defaultPipeline = DB::table('lead_pipelines')->where('is_default', 1)->first()
            ?? DB::table('lead_pipelines')->where('id', 1)->first();

        $defaultPipelineStage = $defaultPipeline
            ? DB::table('lead_pipeline_stages')->where('lead_pipeline_id', $defaultPipeline->id)->orderBy('sort_order')->first()
            : null;

        $partnerPipeline = DB::table('lead_pipelines')->where('name', 'Partners Onboarding')->first()
            ?? DB::table('lead_pipelines')->where('id', 7)->first();

        $partnerPipelineStage = $partnerPipeline
            ? DB::table('lead_pipeline_stages')->where('lead_pipeline_id', $partnerPipeline->id)->orderBy('sort_order')->first()
            : null;

        // 3. Migrate leads from duplicate Partner pipeline (ID: 18) to real Partners Onboarding pipeline (ID: 7)
        if ($partnerPipeline && $partnerPipelineStage) {
            DB::table('leads')
                ->where('lead_pipeline_id', 18)
                ->update([
                    'lead_pipeline_id' => $partnerPipeline->id,
                    'lead_pipeline_stage_id' => $partnerPipelineStage->id,
                ]);
        }

        // 4. Migrate leads from duplicate Default pipeline (ID: 19) to Default Pipeline (ID: 1)
        if ($defaultPipeline && $defaultPipelineStage) {
            DB::table('leads')
                ->where('lead_pipeline_id', 19)
                ->update([
                    'lead_pipeline_id' => $defaultPipeline->id,
                    'lead_pipeline_stage_id' => $defaultPipelineStage->id,
                ]);
        }

        // 5. Delete import test leads created during test runs (pipelines 21, 22, 23, 24, 25)
        $importPipelineIds = [21, 22, 23, 24, 25];
        $importLeadIds = DB::table('leads')->whereIn('lead_pipeline_id', $importPipelineIds)->pluck('id')->toArray();
        if (! empty($importLeadIds)) {
            DB::table('lead_products')->whereIn('lead_id', $importLeadIds)->delete();
            DB::table('attribute_values')->where('entity_type', 'leads')->whereIn('entity_id', $importLeadIds)->delete();
            DB::table('lead_activities')->whereIn('lead_id', $importLeadIds)->delete();
            DB::table('leads')->whereIn('id', $importLeadIds)->delete();
        }

        // 6. Delete all test / duplicate pipelines and their stages
        $testPipelineIds = [9, 18, 19, 20, 21, 22, 23, 24, 25];
        DB::table('lead_pipeline_stages')->whereIn('lead_pipeline_id', $testPipelineIds)->delete();
        DB::table('lead_pipelines')->whereIn('id', $testPipelineIds)->delete();

        // Also clean up by test names just in case IDs differ
        $testNames = [
            'Sample - CHITS',
            'Partner',
            'Default',
            'Enquiry',
            'Chit Pipeline',
            'Import Test Pipeline',
        ];

        $extraTestPipelines = DB::table('lead_pipelines')
            ->where(function ($query) use ($testNames) {
                foreach ($testNames as $name) {
                    $query->orWhere('name', 'like', "%{$name}%");
                }
            })
            ->whereNotIn('id', [1, 3, 4, 5, 7, 8])
            ->whereNotIn('name', ['Default Pipeline', 'Chits', 'Loans', 'Insurance', 'Partners Onboarding', 'Customer Enquiry'])
            ->pluck('id')
            ->toArray();

        if (! empty($extraTestPipelines)) {
            DB::table('lead_pipeline_stages')->whereIn('lead_pipeline_id', $extraTestPipelines)->delete();
            DB::table('lead_pipelines')->whereIn('id', $extraTestPipelines)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // One-way cleanup migration
    }
};
