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
        // 1. Ensure 'city_pincode' (Location / City) custom attribute exists for persons
        $personAttr = DB::table('attributes')
            ->where('code', 'city_pincode')
            ->where('entity_type', 'persons')
            ->first();

        if (! $personAttr) {
            DB::table('attributes')->insert([
                'code' => 'city_pincode',
                'name' => 'Location / City',
                'type' => 'text',
                'lookup_type' => null,
                'entity_type' => 'persons',
                'sort_order' => 6,
                'validation' => null,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 1,
                'is_user_defined' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Safeguard: Ensure 'city_pincode' (City & Pincode) custom attribute exists for leads
        $leadAttr = DB::table('attributes')
            ->where('code', 'city_pincode')
            ->where('entity_type', 'leads')
            ->first();

        if (! $leadAttr) {
            DB::table('attributes')->insert([
                'code' => 'city_pincode',
                'name' => 'City & Pincode',
                'type' => 'text',
                'lookup_type' => null,
                'entity_type' => 'leads',
                'sort_order' => 5,
                'validation' => null,
                'is_required' => 0,
                'is_unique' => 0,
                'quick_add' => 1,
                'is_user_defined' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('attributes')
            ->where('code', 'city_pincode')
            ->where('entity_type', 'persons')
            ->delete();
    }
};
