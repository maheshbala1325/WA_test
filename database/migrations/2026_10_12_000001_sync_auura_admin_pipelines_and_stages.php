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
        // 1. Rename existing 'Partner' pipeline to 'Partners Onboarding' if it exists
        $partnerPipeline = DB::table('lead_pipelines')->where('name', 'Partner')->first();
        if ($partnerPipeline) {
            DB::table('lead_pipelines')->where('id', $partnerPipeline->id)->update([
                'name' => 'Partners Onboarding',
                'updated_at' => now(),
            ]);
        }

        // 2. Define pipelines and stages from Auura Admin Test DB
        $pipelinesData = [
            [
                'name' => 'Default Pipeline',
                'is_default' => 1,
                'rotten_days' => 30,
                'stages' => [
                    ['code' => 'new', 'name' => 'New', 'probability' => 100, 'sort_order' => 1],
                    ['code' => 'follow-up', 'name' => 'Assigned to Agents', 'probability' => 100, 'sort_order' => 2],
                    ['code' => 'prospect', 'name' => 'Contacted/Requirements gathering', 'probability' => 100, 'sort_order' => 3],
                    ['code' => 'won', 'name' => 'Transferrted to service pipelines', 'probability' => 100, 'sort_order' => 4],
                    ['code' => 'lost', 'name' => 'Attempted Contact/No response', 'probability' => 0, 'sort_order' => 5],
                ],
            ],
            [
                'name' => 'Chits',
                'is_default' => 0,
                'rotten_days' => 30,
                'stages' => [
                    ['code' => 'new', 'name' => 'New', 'probability' => 100, 'sort_order' => 1],
                    ['code' => 'assigned-to-agents', 'name' => 'Assigned to Agents', 'probability' => 100, 'sort_order' => 2],
                    ['code' => 'callback-request', 'name' => 'Callback request', 'probability' => 100, 'sort_order' => 3],
                    ['code' => 'followups', 'name' => 'Followups', 'probability' => 100, 'sort_order' => 4],
                    ['code' => 'rings-not-answered', 'name' => 'Ring No Answer', 'probability' => 100, 'sort_order' => 5],
                    ['code' => 'documentsrequirements-gathering', 'name' => 'Call Rejected (Immediate disconnect/ Blocked)', 'probability' => 30, 'sort_order' => 6],
                    ['code' => 'switch-offdoes-not-exist', 'name' => 'Switch off/Does not exist', 'probability' => 100, 'sort_order' => 7],
                    ['code' => 'assigned-to-partners', 'name' => 'Prospects', 'probability' => 50, 'sort_order' => 8],
                    ['code' => 'won', 'name' => 'Converted', 'probability' => 100, 'sort_order' => 9],
                    ['code' => 'lost', 'name' => 'Not Interested/Do not call', 'probability' => 0, 'sort_order' => 10],
                ],
            ],
            [
                'name' => 'Insurance',
                'is_default' => 0,
                'rotten_days' => 30,
                'stages' => [
                    ['code' => 'new', 'name' => 'New', 'probability' => 100, 'sort_order' => 1],
                    ['code' => 'assigned-to-agents', 'name' => 'Assigned to Agents', 'probability' => 100, 'sort_order' => 2],
                    ['code' => 'documentsrequirements-gathering', 'name' => 'Callback request', 'probability' => 30, 'sort_order' => 3],
                    ['code' => 'assigned-to-partners', 'name' => 'Followups', 'probability' => 50, 'sort_order' => 4],
                    ['code' => 'ring-no-answer', 'name' => 'Ring No Answer', 'probability' => 100, 'sort_order' => 5],
                    ['code' => 'call-rejected-immediate-disconnect-blocked', 'name' => 'Call Rejected (Immediate disconnect/ Blocked)', 'probability' => 100, 'sort_order' => 6],
                    ['code' => 'switch-offdoes-not-exist', 'name' => 'Switch off/Does not exist', 'probability' => 100, 'sort_order' => 7],
                    ['code' => 'prospects', 'name' => 'Prospects', 'probability' => 100, 'sort_order' => 8],
                    ['code' => 'won', 'name' => 'Converted', 'probability' => 100, 'sort_order' => 9],
                    ['code' => 'lost', 'name' => 'Not Interested/Do not call', 'probability' => 0, 'sort_order' => 10],
                ],
            ],
            [
                'name' => 'Loans',
                'is_default' => 0,
                'rotten_days' => 30,
                'stages' => [
                    ['code' => 'new', 'name' => 'New', 'probability' => 100, 'sort_order' => 1],
                    ['code' => 'assigned-to-agents', 'name' => 'Assigned to Agents', 'probability' => 100, 'sort_order' => 2],
                    ['code' => 'documentsrequirements-gathering', 'name' => 'Callback request', 'probability' => 30, 'sort_order' => 3],
                    ['code' => 'followups', 'name' => 'Followups', 'probability' => 100, 'sort_order' => 4],
                    ['code' => 'ring-no-answer', 'name' => 'Ring No Answer', 'probability' => 100, 'sort_order' => 5],
                    ['code' => 'call-rejected-immediate-disconnect-blocked', 'name' => 'Call Rejected (Immediate disconnect/ Blocked)', 'probability' => 100, 'sort_order' => 6],
                    ['code' => 'switch-offdoes-not-exist', 'name' => 'Switch off/Does not exist', 'probability' => 100, 'sort_order' => 7],
                    ['code' => 'prospects', 'name' => 'Prospects', 'probability' => 100, 'sort_order' => 8],
                    ['code' => 'won', 'name' => 'Converted', 'probability' => 100, 'sort_order' => 9],
                    ['code' => 'lost', 'name' => 'Not Interested/Do not call', 'probability' => 0, 'sort_order' => 10],
                ],
            ],
            [
                'name' => 'Partners Onboarding',
                'is_default' => 0,
                'rotten_days' => 30,
                'stages' => [
                    ['code' => 'new', 'name' => 'New', 'probability' => 0, 'sort_order' => 1],
                    ['code' => 'generalother-enquiry', 'name' => 'General/other enquiry', 'probability' => 100, 'sort_order' => 2],
                    ['code' => 'documentsrequirements-gathering', 'name' => 'Onboarding Documents/Requirements', 'probability' => 100, 'sort_order' => 3],
                    ['code' => 'kyc-verificationwaiting-for-approval', 'name' => 'KYC Verification/Waiting for approval', 'probability' => 100, 'sort_order' => 4],
                    ['code' => 'won', 'name' => 'Onboraded', 'probability' => 100, 'sort_order' => 5],
                    ['code' => 'lost', 'name' => 'Deferral', 'probability' => 0, 'sort_order' => 6],
                ],
            ],
            [
                'name' => 'Customer Enquiry',
                'is_default' => 0,
                'rotten_days' => 30,
                'stages' => [
                    ['code' => 'new', 'name' => 'New', 'probability' => 100, 'sort_order' => 1],
                    ['code' => 'in-discussioncontacted', 'name' => 'In discussion/Contacted', 'probability' => 20, 'sort_order' => 2],
                    ['code' => 'escalatedsuper-admin-review', 'name' => 'Escalated/Super Admin Review', 'probability' => 100, 'sort_order' => 3],
                    ['code' => 'on-holdfuture-interset', 'name' => 'On Hold/Future Interest', 'probability' => 100, 'sort_order' => 4],
                    ['code' => 'won', 'name' => 'Transferred to Product Pipeline', 'probability' => 100, 'sort_order' => 5],
                    ['code' => 'lost', 'name' => 'General/Other Enquiry', 'probability' => 0, 'sort_order' => 6],
                ],
            ],
            [
                'name' => 'Sample - CHITS',
                'is_default' => 0,
                'rotten_days' => 30,
                'stages' => [
                    ['code' => 'new', 'name' => 'New', 'probability' => 100, 'sort_order' => 1],
                    ['code' => 'assigned-to-agents', 'name' => 'Assigned to Agents', 'probability' => 100, 'sort_order' => 2],
                    ['code' => 'callback-request', 'name' => 'Callback request', 'probability' => 100, 'sort_order' => 3],
                    ['code' => 'followups', 'name' => 'Followups', 'probability' => 100, 'sort_order' => 4],
                    ['code' => 'ring-no-answer', 'name' => 'Ring No Answer', 'probability' => 100, 'sort_order' => 5],
                    ['code' => 'call-rejected-immediate-disconnect-blocked', 'name' => 'Call Rejected (Immediate disconnect/ Blocked)', 'probability' => 100, 'sort_order' => 6],
                    ['code' => 'switch-offdoes-not-exist', 'name' => 'Switch off/Does not exist', 'probability' => 100, 'sort_order' => 7],
                    ['code' => 'prospects', 'name' => 'Prospects', 'probability' => 100, 'sort_order' => 8],
                    ['code' => 'won', 'name' => 'Converted', 'probability' => 100, 'sort_order' => 9],
                    ['code' => 'lost', 'name' => 'Not Interested/Do not call', 'probability' => 0, 'sort_order' => 10],
                ],
            ],
        ];

        foreach ($pipelinesData as $item) {
            $pipeline = DB::table('lead_pipelines')->where('name', $item['name'])->first();

            if (! $pipeline) {
                $pipelineId = DB::table('lead_pipelines')->insertGetId([
                    'name' => $item['name'],
                    'is_default' => $item['is_default'],
                    'won_value_label' => 'Won Value',
                    'won_date_label' => 'Closed At',
                    'lost_reason_label' => 'Lost Reason',
                    'lost_date_label' => 'Closed At',
                    'rotten_days' => $item['rotten_days'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $pipelineId = $pipeline->id;
                DB::table('lead_pipelines')->where('id', $pipelineId)->update([
                    'rotten_days' => $item['rotten_days'],
                    'updated_at' => now(),
                ]);
            }

            foreach ($item['stages'] as $stage) {
                DB::table('lead_pipeline_stages')->updateOrInsert(
                    [
                        'lead_pipeline_id' => $pipelineId,
                        'code' => $stage['code'],
                    ],
                    [
                        'name' => $stage['name'],
                        'probability' => $stage['probability'],
                        'sort_order' => $stage['sort_order'],
                    ]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe down migration: leave existing pipeline and stage data intact
    }
};
