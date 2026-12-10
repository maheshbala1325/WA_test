<?php

namespace Webkul\Admin\Http\Controllers\Contact\Persons;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Http\Controllers\Controller;

class PersonPoolController extends Controller
{
    /**
     * Get live statistics of the master contact pool (Customers only).
     */
    public function stats(): JsonResponse
    {
        $customerQuery = DB::table('persons')
            ->where(function ($q) {
                $q->whereNull('contact_code')
                    ->orWhere('contact_code', '')
                    ->orWhere(function ($sub) {
                        $sub->where('contact_code', 'not like', 'P_%')
                            ->where('contact_code', 'not like', 'PTR-%');
                    });
            });

        $totalContacts = (clone $customerQuery)->count();

        $pipelinedCount = (clone $customerQuery)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('leads')
                    ->whereColumn('leads.person_id', 'persons.id');
            })
            ->count();

        $freshCount = max(0, $totalContacts - $pipelinedCount);

        // Product pipelines only (Chits, Loans, Insurance) - excluding Default Pipeline and Partners Onboarding
        $pipelines = DB::table('lead_pipelines')
            ->select('id', 'name', 'is_default')
            ->where('is_default', 0)
            ->where('id', '!=', 1)
            ->where('name', 'not like', '%Partner%')
            ->orderBy('id')
            ->get();

        return response()->json([
            'total_contacts' => $totalContacts,
            'pipelined_count' => $pipelinedCount,
            'fresh_count' => $freshCount,
            'pipelines' => $pipelines,
        ]);
    }

    /**
     * Release fresh contacts or selected contacts into pipelines (Loan, Chit, Insurance or Partners Onboarding).
     */
    public function releaseBatch(Request $request): JsonResponse
    {
        $request->validate([
            'count' => 'nullable|integer|min:1|max:10000',
            'person_ids' => 'nullable|array',
            'person_ids.*' => 'integer|exists:persons,id',
            'pipeline_ids' => 'nullable|array',
            'pipeline_id' => 'nullable|integer|exists:lead_pipelines,id',
            'user_id' => 'nullable|integer|exists:users,id',
        ]);

        $pipelineIds = $request->input('pipeline_ids');
        if ($request->filled('pipeline_id')) {
            $pipelineIds = [(int) $request->input('pipeline_id')];
        }

        $massActionValue = $request->input('value');

        if (! empty($massActionValue) && $massActionValue !== 'all') {
            $pipelineIds = [(int) $massActionValue];
        }

        // Product pipeline IDs (Chits, Loans, Insurance)
        $allowedProductPipelines = DB::table('lead_pipelines')
            ->where('is_default', 0)
            ->where('id', '!=', 1)
            ->where('name', 'not like', '%Partner%')
            ->pluck('id')
            ->toArray();

        // Partner pipeline IDs (Partners Onboarding)
        $allowedPartnerPipelines = DB::table('lead_pipelines')
            ->where('is_default', 0)
            ->where('id', '!=', 1)
            ->where('name', 'like', '%Partner%')
            ->pluck('id')
            ->toArray();

        // Default to all product pipelines if none specified
        if (empty($pipelineIds)) {
            $pipelineIds = $allowedProductPipelines;
        }

        if (empty($pipelineIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No target pipelines found in the system.',
            ], 422);
        }

        // Disallow Default Pipeline
        if (in_array(1, $pipelineIds, true) || DB::table('lead_pipelines')->whereIn('id', $pipelineIds)->where('is_default', 1)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Contacts cannot be pushed to the Default Pipeline. Default Pipeline is reserved for inbound inquiries (WhatsApp, Webforms, Email, Direct).',
            ], 422);
        }

        $isTargetingPartnerPipeline = ! empty(array_intersect($pipelineIds, $allowedPartnerPipelines));
        $isTargetingProductPipeline = ! empty(array_intersect($pipelineIds, $allowedProductPipelines));

        if ($isTargetingPartnerPipeline && $isTargetingProductPipeline) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot push to both Partner Onboarding and Product pipelines (Chits, Loans, Insurance) in the same batch.',
            ], 422);
        }

        // Fetch Pipeline & Stage 1 details
        $pipelineStages = [];
        foreach ($pipelineIds as $pId) {
            $pipeline = DB::table('lead_pipelines')->find($pId);
            if (! $pipeline) {
                continue;
            }

            $stage = DB::table('lead_pipeline_stages')
                ->where('lead_pipeline_id', $pId)
                ->orderBy('sort_order', 'asc')
                ->first();

            if ($stage) {
                $pipelineStages[] = [
                    'pipeline_id' => $pipeline->id,
                    'pipeline_name' => $pipeline->name,
                    'stage_id' => $stage->id,
                    'stage_name' => $stage->name,
                ];
            }
        }

        if (empty($pipelineStages)) {
            return response()->json([
                'success' => false,
                'message' => 'Could not determine starting stage for the selected pipelines.',
            ], 422);
        }

        // Resolve Default Source and Type
        $sourceId = DB::table('lead_sources')
            ->where('name', 'Upload')
            ->orWhere('name', 'like', '%Upload%')
            ->value('id') ?? 18;

        $targetTypeId = $isTargetingPartnerPipeline ? 1 : 2;
        $titlePrefix = $isTargetingPartnerPipeline ? 'Partner' : 'Customer';
        $desc = $isTargetingPartnerPipeline ? 'Partner Onboarding Push' : 'Contact Pool Batch Release';

        $now = now();
        $targetUserId = $request->filled('user_id') ? (int) $request->input('user_id') : null;
        $targetPersons = [];

        // Scenario 1: Specific person IDs selected via checkboxes (Option B)
        $selectedIds = $request->input('indices') ?? $request->input('person_ids');
        if (! empty($selectedIds) && is_array($selectedIds)) {
            $targetPersons = DB::table('persons')
                ->whereIn('id', $selectedIds)
                ->select('id', 'name', 'contact_numbers', 'user_id', 'assigned_at', 'contact_code')
                ->get();

            // Validate contact type matching target pipeline
            if ($isTargetingPartnerPipeline) {
                $invalidCustomers = $targetPersons->filter(function ($p) {
                    $code = trim($p->contact_code ?? '');

                    return ! (str_starts_with($code, 'P_') || str_starts_with($code, 'PTR-') || str_contains($code, 'PARTNER'));
                });

                if ($invalidCustomers->isNotEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Customer contacts cannot be pushed to Partners Onboarding. Only Partner contacts (P_...) can be pushed to Partners Onboarding.',
                    ], 422);
                }
            } else {
                $invalidPartners = $targetPersons->filter(function ($p) {
                    $code = trim($p->contact_code ?? '');

                    return str_starts_with($code, 'P_') || str_starts_with($code, 'PTR-') || str_contains($code, 'PARTNER');
                });

                if ($invalidPartners->isNotEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Partner contacts cannot be pushed to product pipelines (Chits, Loans, Insurance). Only Customer contacts can be pushed to product pipelines.',
                    ], 422);
                }
            }
        }
        // Scenario 2: Batch count released from fresh pool (Option A)
        else {
            if ($isTargetingPartnerPipeline) {
                return response()->json([
                    'success' => false,
                    'message' => 'Batch creation from the fresh contact pool is strictly reserved for Customers in product pipelines.',
                ], 422);
            }

            $count = (int) $request->input('count');
            if ($count <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide a valid contact count greater than 0.',
                ], 422);
            }

            $freshQuery = DB::table('persons')
                ->where(function ($q) {
                    $q->whereNull('contact_code')
                        ->orWhere('contact_code', '')
                        ->orWhere(function ($sub) {
                            $sub->where('contact_code', 'not like', 'P_%')
                                ->where('contact_code', 'not like', 'PTR-%');
                        });
                })
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('leads')
                        ->whereColumn('leads.person_id', 'persons.id');
                });

            $freshTotal = $freshQuery->count();

            if ($freshTotal <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No eligible contacts found outside pipelines to create leads for.',
                ], 422);
            }

            if ($count > $freshTotal) {
                return response()->json([
                    'success' => false,
                    'message' => "The requested count ({$count}) cannot exceed the available contacts not in pipelines ({$freshTotal}).",
                ], 422);
            }

            $targetPersons = $freshQuery
                ->orderBy('id', 'asc')
                ->limit($count)
                ->select('id', 'name', 'contact_numbers', 'user_id', 'assigned_at', 'contact_code')
                ->get();
        }

        if ($targetPersons->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No eligible contacts found to release into the pipelines.',
            ], 400);
        }

        $leadsToInsert = [];
        $totalLeadsCount = 0;

        foreach ($targetPersons as $person) {
            $leadUserId = $targetUserId ?? $person->user_id ?? null;
            $leadAssignedAt = $leadUserId ? ($person->assigned_at ?: $now) : null;

            foreach ($pipelineStages as $ps) {
                // Check if this person already has a lead in this specific pipeline
                $exists = DB::table('leads')
                    ->where('person_id', $person->id)
                    ->where('lead_pipeline_id', $ps['pipeline_id'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $leadsToInsert[] = [
                    'title' => $person->name ?: $titlePrefix,
                    'description' => $desc,
                    'person_id' => $person->id,
                    'lead_pipeline_id' => $ps['pipeline_id'],
                    'lead_pipeline_stage_id' => $ps['stage_id'],
                    'lead_source_id' => $sourceId,
                    'lead_type_id' => $targetTypeId,
                    'status' => 1, // Open
                    'user_id' => $leadUserId,
                    'assigned_at' => $leadAssignedAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $totalLeadsCount++;
            }
        }

        if ($totalLeadsCount === 0) {
            return response()->json([
                'success' => false,
                'message' => 'The selected contact(s) are already active in the chosen pipeline(s). No new leads were created.',
            ], 422);
        }

        // Insert in chunks of 500
        if (! empty($leadsToInsert)) {
            foreach (array_chunk($leadsToInsert, 500) as $chunk) {
                DB::table('leads')->insert($chunk);
            }

            // Sync person contact code and role if needed
            $contactRoleAttrId = DB::table('attributes')
                ->where('code', 'contact_role')
                ->where('entity_type', 'persons')
                ->value('id') ?? 81;

            $roleOptionId = $isTargetingPartnerPipeline ? 58 : 57;

            foreach ($targetPersons as $person) {
                $code = $person->contact_code;
                if ($isTargetingPartnerPipeline) {
                    if (empty($code) || (! str_starts_with($code, 'P_') && ! str_starts_with($code, 'PTR-'))) {
                        $newCode = 'P_'.str_pad($person->id, 6, '0', STR_PAD_LEFT);
                        DB::table('persons')->where('id', $person->id)->update(['contact_code' => $newCode]);
                    }
                } else {
                    if (empty($code) || ! str_starts_with($code, 'C_')) {
                        $newCode = 'C_'.str_pad($person->id, 6, '0', STR_PAD_LEFT);
                        DB::table('persons')->where('id', $person->id)->update(['contact_code' => $newCode]);
                    }
                }

                DB::table('attribute_values')->updateOrInsert(
                    [
                        'entity_id' => $person->id,
                        'entity_type' => 'persons',
                        'attribute_id' => $contactRoleAttrId,
                    ],
                    [
                        'integer_value' => $roleOptionId,
                    ]
                );
            }

            // Sync person location (city_pincode) to newly created pipeline leads
            $personCityAttrId = DB::table('attributes')->where('code', 'city_pincode')->where('entity_type', 'persons')->value('id') ?? 109;
            $leadCityAttrId = DB::table('attributes')->where('code', 'city_pincode')->where('entity_type', 'leads')->value('id') ?? 66;

            $personLocationMap = DB::table('attribute_values')
                ->where('entity_type', 'persons')
                ->where('attribute_id', $personCityAttrId)
                ->whereIn('entity_id', $targetPersons->pluck('id'))
                ->pluck('text_value', 'entity_id')
                ->toArray();

            if (! empty($personLocationMap)) {
                $newLeads = DB::table('leads')
                    ->whereIn('person_id', array_keys($personLocationMap))
                    ->where('created_at', $now)
                    ->select('id', 'person_id')
                    ->get();

                $leadAttrsToInsert = [];
                foreach ($newLeads as $nl) {
                    $loc = $personLocationMap[$nl->person_id] ?? null;
                    if ($loc) {
                        $leadAttrsToInsert[] = [
                            'entity_type' => 'leads',
                            'entity_id' => $nl->id,
                            'attribute_id' => $leadCityAttrId,
                            'text_value' => $loc,
                        ];
                    }
                }

                if (! empty($leadAttrsToInsert)) {
                    DB::table('attribute_values')->insert($leadAttrsToInsert);
                }
            }
        }

        if ($targetUserId && ! empty($targetPersons)) {
            DB::table('persons')->whereIn('id', $targetPersons->pluck('id'))->update([
                'user_id' => $targetUserId,
                'assigned_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $releasedCount = count($targetPersons);

        return response()->json([
            'success' => true,
            'message' => "Successfully released {$releasedCount} contacts ({$totalLeadsCount} new leads created across pipelines).",
            'released_persons' => $releasedCount,
            'created_leads' => $totalLeadsCount,
        ]);
    }
}
