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
        $attributesData = [
            // 1. Chits - Type
            [
                'code' => 'chit_type',
                'name' => 'Chit Type',
                'type' => 'select',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 100,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => ['Chits'],
            ],

            // 2. Loans - Type
            [
                'code' => 'loan_type',
                'name' => 'Loan Type',
                'type' => 'select',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 104,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => ['Personal loan', 'Home Loan', 'Business Loan', 'Loan Against Property'],
            ],

            // 3. Insurance - Type
            [
                'code' => 'insurance_type',
                'name' => 'Insurance Type',
                'type' => 'select',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 108,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => ['Life Insurance', 'Health Insurance', 'General Insurance'],
            ],
        ];

        foreach ($attributesData as $data) {
            $options = $data['options'] ?? [];
            unset($data['options']);

            $attribute = Attribute::firstOrCreate(
                [
                    'code' => $data['code'],
                    'entity_type' => $data['entity_type'],
                ],
                $data
            );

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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $codes = ['chit_type', 'loan_type', 'insurance_type'];

        $attributes = Attribute::where('entity_type', 'leads')
            ->whereIn('code', $codes)
            ->get();

        foreach ($attributes as $attribute) {
            AttributeOption::where('attribute_id', $attribute->id)->delete();
            DB::table('attribute_values')->where('attribute_id', $attribute->id)->delete();
            $attribute->delete();
        }
    }
};
