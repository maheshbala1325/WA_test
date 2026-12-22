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
        $attributes = [
            [
                'code' => 'first_call_date',
                'name' => 'First Call Date',
                'type' => 'date',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 24,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
            ],
            [
                'code' => 'last_call_date',
                'name' => 'Last Call Date',
                'type' => 'date',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 25,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
            ],
            [
                'code' => 'lead_feedback',
                'name' => 'Feedback',
                'type' => 'select',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 26,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [
                    'Callback request',
                    'Call unanswered',
                    'Number Switched off',
                    'Not reachable',
                    'Others',
                ],
            ],
        ];

        foreach ($attributes as $data) {
            $sortOrder = $data['sort_order'] ?? null;
            unset($data['options'], $data['sort_order']);

            $attribute = Attribute::firstOrCreate(
                [
                    'code' => $data['code'],
                    'entity_type' => $data['entity_type'],
                ],
                $data
            );

            if ($sortOrder !== null) {
                DB::table('attributes')
                    ->where('id', $attribute->id)
                    ->update(['sort_order' => $sortOrder]);
            }

            if (! empty($options)) {
                foreach ($options as $index => $optionName) {
                    AttributeOption::firstOrCreate(
                        [
                            'attribute_id' => $attribute->id,
                            'name' => $optionName,
                        ],
                        [
                            'sort_order' => $index + 1,
                        ]
                    );
                }
            }
        }

        // Push primary_service_interest (Service Interest) to sort_order 27
        Attribute::where('code', 'primary_service_interest')
            ->where('entity_type', 'leads')
            ->update(['sort_order' => 27]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $codes = ['first_call_date', 'last_call_date', 'lead_feedback'];

        $attributes = Attribute::where('entity_type', 'leads')
            ->whereIn('code', $codes)
            ->get();

        foreach ($attributes as $attribute) {
            AttributeOption::where('attribute_id', $attribute->id)->delete();
            $attribute->delete();
        }

        Attribute::where('code', 'primary_service_interest')
            ->where('entity_type', 'leads')
            ->update(['sort_order' => 24]);
    }
};
