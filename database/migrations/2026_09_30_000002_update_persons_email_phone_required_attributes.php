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
        // Make Phone mandatory and Email optional for Persons
        DB::table('attributes')
            ->where('entity_type', 'persons')
            ->where('code', 'contact_numbers')
            ->update([
                'is_required' => 1,
                'updated_at' => now(),
            ]);

        DB::table('attributes')
            ->where('entity_type', 'persons')
            ->where('code', 'emails')
            ->update([
                'is_required' => 0,
                'is_unique' => 0,
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('attributes')
            ->where('entity_type', 'persons')
            ->where('code', 'contact_numbers')
            ->update([
                'is_required' => 0,
                'updated_at' => now(),
            ]);

        DB::table('attributes')
            ->where('entity_type', 'persons')
            ->where('code', 'emails')
            ->update([
                'is_required' => 1,
                'updated_at' => now(),
            ]);
    }
};
