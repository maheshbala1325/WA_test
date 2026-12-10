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
        // Only Name, Contact Number, and Type are mandatory.
        // Make title, lead_source_id, and lead_category optional in attributes table.
        DB::table('attributes')
            ->where('entity_type', 'leads')
            ->whereIn('code', ['title', 'lead_source_id', 'lead_category'])
            ->update(['is_required' => 0]);

        DB::table('attributes')
            ->where('entity_type', 'leads')
            ->where('code', 'lead_type_id')
            ->update(['is_required' => 1]);

        DB::table('attributes')
            ->where('entity_type', 'persons')
            ->where('code', 'name')
            ->update(['is_required' => 1]);

        DB::table('attributes')
            ->where('entity_type', 'persons')
            ->where('code', 'contact_numbers')
            ->update(['is_required' => 1]);

        DB::table('attributes')
            ->where('entity_type', 'persons')
            ->where('code', 'emails')
            ->update(['is_required' => 0]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('attributes')
            ->where('entity_type', 'leads')
            ->whereIn('code', ['title', 'lead_source_id', 'lead_category'])
            ->update(['is_required' => 1]);
    }
};
