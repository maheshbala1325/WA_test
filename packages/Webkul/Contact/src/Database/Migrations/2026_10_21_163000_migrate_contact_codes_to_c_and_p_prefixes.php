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
        // Migrate persons contact_code from CUSTOMER_ to C_
        DB::table('persons')
            ->where('contact_code', 'like', 'CUSTOMER_%')
            ->update([
                'contact_code' => DB::raw("CONCAT('C_', SUBSTRING(contact_code, 10))"),
            ]);

        // Migrate persons contact_code from PARTNER_ to P_
        DB::table('persons')
            ->where('contact_code', 'like', 'PARTNER_%')
            ->update([
                'contact_code' => DB::raw("CONCAT('P_', SUBSTRING(contact_code, 9))"),
            ]);

        // Migrate attribute_values for existing_customer_id
        $customerAttr = DB::table('attributes')->where('code', 'existing_customer_id')->first();
        if ($customerAttr) {
            DB::table('attribute_values')
                ->where('attribute_id', $customerAttr->id)
                ->where('text_value', 'like', 'CUSTOMER_%')
                ->update([
                    'text_value' => DB::raw("CONCAT('C_', SUBSTRING(text_value, 10))"),
                ]);
        }

        // Migrate attribute_values for existing_partner_id
        $partnerAttr = DB::table('attributes')->where('code', 'existing_partner_id')->first();
        if ($partnerAttr) {
            DB::table('attribute_values')
                ->where('attribute_id', $partnerAttr->id)
                ->where('text_value', 'like', 'PARTNER_%')
                ->update([
                    'text_value' => DB::raw("CONCAT('P_', SUBSTRING(text_value, 9))"),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert persons contact_code from C_ to CUSTOMER_
        DB::table('persons')
            ->where('contact_code', 'like', 'C_%')
            ->update([
                'contact_code' => DB::raw("CONCAT('CUSTOMER_', SUBSTRING(contact_code, 3))"),
            ]);

        // Revert persons contact_code from P_ to PARTNER_
        DB::table('persons')
            ->where('contact_code', 'like', 'P_%')
            ->update([
                'contact_code' => DB::raw("CONCAT('PARTNER_', SUBSTRING(contact_code, 3))"),
            ]);

        // Revert attribute_values for existing_customer_id
        $customerAttr = DB::table('attributes')->where('code', 'existing_customer_id')->first();
        if ($customerAttr) {
            DB::table('attribute_values')
                ->where('attribute_id', $customerAttr->id)
                ->where('text_value', 'like', 'C_%')
                ->update([
                    'text_value' => DB::raw("CONCAT('CUSTOMER_', SUBSTRING(text_value, 3))"),
                ]);
        }

        // Revert attribute_values for existing_partner_id
        $partnerAttr = DB::table('attributes')->where('code', 'existing_partner_id')->first();
        if ($partnerAttr) {
            DB::table('attribute_values')
                ->where('attribute_id', $partnerAttr->id)
                ->where('text_value', 'like', 'P_%')
                ->update([
                    'text_value' => DB::raw("CONCAT('PARTNER_', SUBSTRING(text_value, 3))"),
                ]);
        }
    }
};
