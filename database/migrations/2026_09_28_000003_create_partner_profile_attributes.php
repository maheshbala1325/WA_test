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
                'code' => 'partner_address',
                'name' => 'Address',
                'type' => 'textarea',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 120,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'partner_branches',
                'name' => 'Branches',
                'type' => 'text',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 121,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'partner_years_of_service',
                'name' => 'Years of service',
                'type' => 'text',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 122,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'partner_commission_type',
                'name' => 'Commission',
                'type' => 'select',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 123,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [
                    'Short term',
                    'Long term',
                ],
            ],
            [
                'code' => 'partner_commission_percentage',
                'name' => 'Commission Percentage',
                'type' => 'text',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 124,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [],
            ],
            [
                'code' => 'partner_preferred_customer',
                'name' => 'Preferred customer',
                'type' => 'select',
                'entity_type' => 'leads',
                'lookup_type' => null,
                'validation' => null,
                'sort_order' => 125,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 0,
                'is_user_defined' => 1,
                'options' => [
                    'Commitment',
                    'Savings',
                    'Any',
                ],
            ],
        ];

        foreach ($attributes as $data) {
            $options = $data['options'] ?? [];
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $codes = [
            'partner_address',
            'partner_branches',
            'partner_years_of_service',
            'partner_commission_type',
            'partner_commission_percentage',
            'partner_preferred_customer',
        ];

        $attributes = Attribute::whereIn('code', $codes)
            ->where('entity_type', 'leads')
            ->get();

        foreach ($attributes as $attribute) {
            AttributeOption::where('attribute_id', $attribute->id)->delete();
            $attribute->delete();
        }
    }
};
