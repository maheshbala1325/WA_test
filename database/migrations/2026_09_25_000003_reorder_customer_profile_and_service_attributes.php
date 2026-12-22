<?php

use Illuminate\Database\Migrations\Migration;
use Webkul\Attribute\Models\Attribute;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $attributeUpdates = [
            // Customer Profile sequence: Intent -> Occupation -> Monthly Income -> Service Interest
            'scheme_intent' => [
                'name' => 'Intent',
                'sort_order' => 21,
            ],
            'employment_type' => [
                'name' => 'Occupation',
                'sort_order' => 22,
            ],
            'monthly_income_range' => [
                'name' => 'Monthly Income',
                'sort_order' => 23,
            ],
            'primary_service_interest' => [
                'name' => 'Service Interest',
                'sort_order' => 24,
            ],

            // Chits Details (chit_type is 1st field)
            'chit_type' => [
                'sort_order' => 30,
            ],
            'chit_value' => [
                'sort_order' => 31,
            ],
            'chit_duration' => [
                'sort_order' => 32,
            ],
            'chit_monthly_payment' => [
                'sort_order' => 33,
            ],
            'chit_plan' => [
                'sort_order' => 34,
            ],

            // Loans Details (loan_type is 1st field)
            'loan_type' => [
                'sort_order' => 40,
            ],
            'loan_required_value' => [
                'sort_order' => 41,
            ],
            'loan_duration' => [
                'sort_order' => 42,
            ],
            'loan_cibil_score' => [
                'sort_order' => 43,
            ],
            'loan_rate_of_interest' => [
                'sort_order' => 44,
            ],

            // Insurance Details (insurance_type is 1st field)
            'insurance_type' => [
                'sort_order' => 50,
            ],
            'insurance_sum_assured' => [
                'sort_order' => 51,
            ],
            'insurance_yearly_premium' => [
                'sort_order' => 52,
            ],
            'insurance_monthly_premium' => [
                'sort_order' => 53,
            ],
        ];

        foreach ($attributeUpdates as $code => $fields) {
            Attribute::where('code', $code)
                ->where('entity_type', 'leads')
                ->update($fields);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert names if needed
        Attribute::where('code', 'scheme_intent')->where('entity_type', 'leads')->update(['name' => 'Enquiry Scheme Intent']);
        Attribute::where('code', 'employment_type')->where('entity_type', 'leads')->update(['name' => 'Employment Type']);
        Attribute::where('code', 'monthly_income_range')->where('entity_type', 'leads')->update(['name' => 'Monthly Income / Turnover']);
        Attribute::where('code', 'primary_service_interest')->where('entity_type', 'leads')->update(['name' => 'Primary Service Interest']);
    }
};
