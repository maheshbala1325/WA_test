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

        // 1. Resolve Lead Types
        $partnerTypeId = DB::table('lead_types')
            ->where('name', 'like', '%Partner%')
            ->value('id') ?? 1;

        $customerTypeId = DB::table('lead_types')
            ->where('name', 'like', '%Customer%')
            ->value('id') ?? 2;

        // 2. Resolve Pipelines
        $partnerPipelineIds = DB::table('lead_pipelines')
            ->where('is_default', 0)
            ->where(function ($q) {
                $q->where('id', 161)
                    ->orWhere('name', 'like', '%Partner%');
            })
            ->pluck('id')
            ->toArray();

        $productPipelineIds = DB::table('lead_pipelines')
            ->where('is_default', 0)
            ->where('id', '!=', 1)
            ->where('name', 'not like', '%Partner%')
            ->pluck('id')
            ->toArray();

        // 3. Update leads in Product Pipelines to Customer type
        if (! empty($productPipelineIds)) {
            DB::table('leads')
                ->whereIn('lead_pipeline_id', $productPipelineIds)
                ->where(function ($q) use ($customerTypeId) {
                    $q->whereNull('lead_type_id')
                        ->orWhere('lead_type_id', '!=', $customerTypeId);
                })
                ->update(['lead_type_id' => $customerTypeId]);
        }

        // 4. Update leads in Partner Pipelines to Partner type
        if (! empty($partnerPipelineIds)) {
            DB::table('leads')
                ->whereIn('lead_pipeline_id', $partnerPipelineIds)
                ->where(function ($q) use ($partnerTypeId) {
                    $q->whereNull('lead_type_id')
                        ->orWhere('lead_type_id', '!=', $partnerTypeId);
                })
                ->update(['lead_type_id' => $partnerTypeId]);

            // Sync persons of partner leads to have Partner contact_role (58)
            $contactRoleAttrId = DB::table('attributes')
                ->where('code', 'contact_role')
                ->where('entity_type', 'persons')
                ->value('id') ?? 81;

            $partnerOptionId = DB::table('attribute_options')
                ->where('attribute_id', $contactRoleAttrId)
                ->where('name', 'Partner')
                ->value('id') ?? 58;

            $partnerPersonIds = DB::table('leads')
                ->whereIn('lead_pipeline_id', $partnerPipelineIds)
                ->whereNotNull('person_id')
                ->pluck('person_id')
                ->unique();

            foreach ($partnerPersonIds as $personId) {
                DB::table('attribute_values')->updateOrInsert(
                    [
                        'entity_id' => $personId,
                        'entity_type' => 'persons',
                        'attribute_id' => $contactRoleAttrId,
                    ],
                    [
                        'integer_value' => $partnerOptionId,
                    ]
                );

                $person = DB::table('persons')->find($personId);
                if ($person && (empty($person->contact_code) || str_starts_with($person->contact_code, 'C_'))) {
                    $newCode = 'P_'.str_pad($person->id, 6, '0', STR_PAD_LEFT);
                    DB::table('persons')->where('id', $person->id)->update(['contact_code' => $newCode]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op
    }
};
