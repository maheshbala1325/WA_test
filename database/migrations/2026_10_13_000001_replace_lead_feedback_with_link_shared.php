<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Remove lead_feedback attribute, its options, and values if present
        $feedbackAttr = Attribute::where('code', 'lead_feedback')
            ->where('entity_type', 'leads')
            ->first();

        if ($feedbackAttr) {
            DB::table('attribute_values')->where('attribute_id', $feedbackAttr->id)->delete();
            AttributeOption::where('attribute_id', $feedbackAttr->id)->delete();
            $feedbackAttr->delete();
        }

        // 2. Create link_shared attribute (Select: Yes / No)
        $linkSharedAttr = Attribute::firstOrCreate(
            [
                'code' => 'link_shared',
                'entity_type' => 'leads',
            ],
            [
                'name' => 'Link Shared',
                'type' => 'select',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 26,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
            ]
        );

        // Ensure sort_order is set
        DB::table('attributes')
            ->where('id', $linkSharedAttr->id)
            ->update(['sort_order' => 26]);

        // 3. Create options for link_shared: Yes, No
        $options = ['Yes', 'No'];
        foreach ($options as $index => $optionName) {
            AttributeOption::firstOrCreate(
                [
                    'attribute_id' => $linkSharedAttr->id,
                    'name' => $optionName,
                ],
                [
                    'sort_order' => $index + 1,
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Remove link_shared attribute, its options, and values
        $linkSharedAttr = Attribute::where('code', 'link_shared')
            ->where('entity_type', 'leads')
            ->first();

        if ($linkSharedAttr) {
            DB::table('attribute_values')->where('attribute_id', $linkSharedAttr->id)->delete();
            AttributeOption::where('attribute_id', $linkSharedAttr->id)->delete();
            $linkSharedAttr->delete();
        }

        // 2. Re-create lead_feedback attribute
        $feedbackAttr = Attribute::firstOrCreate(
            [
                'code' => 'lead_feedback',
                'entity_type' => 'leads',
            ],
            [
                'name' => 'Feedback',
                'type' => 'select',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 26,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
            ]
        );

        $options = [
            'Callback request',
            'Call unanswered',
            'Number Switched off',
            'Not reachable',
            'Others',
        ];

        foreach ($options as $index => $optionName) {
            AttributeOption::firstOrCreate(
                [
                    'attribute_id' => $feedbackAttr->id,
                    'name' => $optionName,
                ],
                [
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
};
