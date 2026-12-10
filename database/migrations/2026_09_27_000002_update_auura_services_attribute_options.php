<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Attribute\Models\AttributeValue;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $serviceAttr = Attribute::where('code', 'primary_service_interest')
            ->where('entity_type', 'leads')
            ->first();

        if (! $serviceAttr) {
            return;
        }

        // 1. Ensure clean parent service options exist
        $cleanServices = [
            'Chits' => 1,
            'Loans' => 2,
            'Insurance' => 3,
        ];

        $serviceOptionModels = [];
        foreach ($cleanServices as $name => $order) {
            $serviceOptionModels[$name] = AttributeOption::firstOrCreate(
                [
                    'attribute_id' => $serviceAttr->id,
                    'name' => $name,
                ],
                [
                    'sort_order' => $order,
                ]
            );
        }

        // Sub-type attribute references
        $chitTypeAttr = Attribute::where('code', 'chit_type')->where('entity_type', 'leads')->first();
        $loanTypeAttr = Attribute::where('code', 'loan_type')->where('entity_type', 'leads')->first();
        $insuranceTypeAttr = Attribute::where('code', 'insurance_type')->where('entity_type', 'leads')->first();

        // Map old sub-type option names to (Target Service, Target Sub-Type Code, Target Sub-Type Option Name)
        $mapping = [
            'Chit funds' => ['service' => 'Chits', 'attr' => $chitTypeAttr, 'option' => 'Chits'],
            'Personal Loan' => ['service' => 'Loans', 'attr' => $loanTypeAttr, 'option' => 'Personal loan'],
            'Business Loan' => ['service' => 'Loans', 'attr' => $loanTypeAttr, 'option' => 'Business Loan'],
            'Home Loan' => ['service' => 'Loans', 'attr' => $loanTypeAttr, 'option' => 'Home Loan'],
            'LAP' => ['service' => 'Loans', 'attr' => $loanTypeAttr, 'option' => 'Loan Against Property'],
            'Life Insurance' => ['service' => 'Insurance', 'attr' => $insuranceTypeAttr, 'option' => 'Life Insurance'],
            'Health Insurance' => ['service' => 'Insurance', 'attr' => $insuranceTypeAttr, 'option' => 'Health Insurance'],
            'General Insurance' => ['service' => 'Insurance', 'attr' => $insuranceTypeAttr, 'option' => 'General Insurance'],
        ];

        // Find existing options for primary_service_interest that are not the clean categories
        $oldOptions = AttributeOption::where('attribute_id', $serviceAttr->id)
            ->whereNotIn('name', array_keys($cleanServices))
            ->get();

        foreach ($oldOptions as $oldOpt) {
            if (isset($mapping[$oldOpt->name])) {
                $target = $mapping[$oldOpt->name];
                $newServiceOpt = $serviceOptionModels[$target['service']];

                // Migrate all lead values referencing this old option
                $leadValues = AttributeValue::where('attribute_id', $serviceAttr->id)
                    ->where('integer_value', $oldOpt->id)
                    ->get();

                foreach ($leadValues as $val) {
                    // Update primary_service_interest to the parent category
                    $val->update(['integer_value' => $newServiceOpt->id]);

                    // If target attribute exists, set the sub-type value if not already set
                    if ($target['attr']) {
                        $subTypeOpt = AttributeOption::where('attribute_id', $target['attr']->id)
                            ->where('name', $target['option'])
                            ->first();

                        if ($subTypeOpt) {
                            AttributeValue::firstOrCreate(
                                [
                                    'entity_id' => $val->entity_id,
                                    'attribute_id' => $target['attr']->id,
                                    'entity_type' => 'leads',
                                ],
                                [
                                    'integer_value' => $subTypeOpt->id,
                                ]
                            );
                        }
                    }
                }
            }

            // Remove obsolete option from primary_service_interest
            $oldOpt->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $serviceAttr = Attribute::where('code', 'primary_service_interest')
            ->where('entity_type', 'leads')
            ->first();

        if (! $serviceAttr) {
            return;
        }

        // Restore original options if rolled back
        $originalOptions = [
            'Chit funds', 'Life Insurance', 'Health Insurance', 'General Insurance',
            'Personal Loan', 'Business Loan', 'Home Loan', 'LAP',
            'New Partner Onboarding', 'Existing Partners Enquiry',
        ];

        foreach ($originalOptions as $index => $name) {
            AttributeOption::firstOrCreate(
                [
                    'attribute_id' => $serviceAttr->id,
                    'name' => $name,
                ],
                [
                    'sort_order' => $index + 1,
                ]
            );
        }

        AttributeOption::where('attribute_id', $serviceAttr->id)
            ->whereIn('name', ['Chits', 'Loans', 'Insurance'])
            ->delete();
    }
};
