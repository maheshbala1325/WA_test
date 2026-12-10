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
            // 1. Chits
            [
                'code' => 'chit_value',
                'name' => 'Chit Value',
                'type' => 'price',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => 'decimal',
                'sort_order' => 101,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'chit_duration',
                'name' => 'Duration (Months)',
                'type' => 'text',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => 'numeric',
                'sort_order' => 102,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'chit_monthly_payment',
                'name' => 'Monthly Payment',
                'type' => 'price',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => 'decimal',
                'sort_order' => 103,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'chit_plan',
                'name' => 'Plan',
                'type' => 'select',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 104,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => ['Commitment', 'Savings'],
            ],

            // 2. Loans
            [
                'code' => 'loan_required_value',
                'name' => 'Required Loan Value',
                'type' => 'price',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => 'decimal',
                'sort_order' => 105,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'loan_duration',
                'name' => 'Duration',
                'type' => 'text',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 106,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'loan_cibil_score',
                'name' => 'CIBIL Score',
                'type' => 'text',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => 'numeric',
                'sort_order' => 107,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'loan_rate_of_interest',
                'name' => 'Rate of Interest',
                'type' => 'text',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 108,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],

            // 3. Insurance
            [
                'code' => 'insurance_sum_assured',
                'name' => 'Sum Assured Value',
                'type' => 'price',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => 'decimal',
                'sort_order' => 109,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'insurance_yearly_premium',
                'name' => 'Yearly Premium',
                'type' => 'price',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => 'decimal',
                'sort_order' => 110,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'insurance_monthly_premium',
                'name' => 'Monthly Premium',
                'type' => 'price',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => 'decimal',
                'sort_order' => 111,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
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
        $codes = [
            'chit_value',
            'chit_duration',
            'chit_monthly_payment',
            'chit_plan',
            'loan_required_value',
            'loan_duration',
            'loan_cibil_score',
            'loan_rate_of_interest',
            'insurance_sum_assured',
            'insurance_yearly_premium',
            'insurance_monthly_premium',
        ];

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
