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
        // 1. Rename user_id attribute to 'Auura Agent' for persons & organizations
        DB::table('attributes')
            ->where('code', 'user_id')
            ->whereIn('entity_type', ['persons', 'organizations'])
            ->update(['name' => 'Auura Agent']);

        // 2. Clean up 'Business Partner' to 'Partner' for contact_role
        $contactRoleAttr = DB::table('attributes')
            ->where('code', 'contact_role')
            ->where('entity_type', 'persons')
            ->first();

        if ($contactRoleAttr) {
            $bpOption = DB::table('attribute_options')
                ->where('attribute_id', $contactRoleAttr->id)
                ->where('name', 'Business Partner')
                ->first();

            $partnerOption = DB::table('attribute_options')
                ->where('attribute_id', $contactRoleAttr->id)
                ->where('name', 'Partner')
                ->first();

            if ($partnerOption && $bpOption) {
                DB::table('person_attribute_values')
                    ->where('attribute_id', $contactRoleAttr->id)
                    ->where('text_value', $bpOption->id)
                    ->update(['text_value' => $partnerOption->id]);

                DB::table('person_attribute_values')
                    ->where('attribute_id', $contactRoleAttr->id)
                    ->where('integer_value', $bpOption->id)
                    ->update(['integer_value' => $partnerOption->id]);

                DB::table('attribute_options')
                    ->where('id', $bpOption->id)
                    ->delete();
            } elseif ($bpOption) {
                DB::table('attribute_options')
                    ->where('id', $bpOption->id)
                    ->update(['name' => 'Partner']);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('attributes')
            ->where('code', 'user_id')
            ->whereIn('entity_type', ['persons', 'organizations'])
            ->update(['name' => 'Sales Owner']);
    }
};
