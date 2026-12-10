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
        $tablePrefix = DB::getTablePrefix();

        $attributeId = DB::table('attributes')
            ->where('code', 'contact_role')
            ->where('entity_type', 'persons')
            ->value('id');

        if (! $attributeId) {
            return;
        }

        $customerOptionId = DB::table('attribute_options')
            ->where('attribute_id', $attributeId)
            ->where('name', 'Customer')
            ->value('id');

        $partnerOptionId = DB::table('attribute_options')
            ->where('attribute_id', $attributeId)
            ->where('name', 'Partner')
            ->value('id');

        if (! $customerOptionId || ! $partnerOptionId) {
            return;
        }

        $validOptionIds = [(int) $customerOptionId, (int) $partnerOptionId];

        // 1. Remap invalid options for Partner contacts (P_%, PTR-%, %PARTNER%) to Partner option ID
        DB::statement("
            UPDATE {$tablePrefix}attribute_values av
            JOIN {$tablePrefix}persons p ON av.entity_id = p.id
            SET av.integer_value = {$partnerOptionId}
            WHERE av.entity_type = 'persons'
              AND av.attribute_id = {$attributeId}
              AND (av.integer_value NOT IN (".implode(',', $validOptionIds).") OR av.integer_value IS NULL)
              AND (p.contact_code LIKE 'P_%' OR p.contact_code LIKE 'PTR-%' OR p.contact_code LIKE '%PARTNER%')
        ");

        // 2. Remap any remaining invalid contact_role options (such as option 56/LAP) to Customer option ID
        DB::statement("
            UPDATE {$tablePrefix}attribute_values av
            SET av.integer_value = {$customerOptionId}
            WHERE av.entity_type = 'persons'
              AND av.attribute_id = {$attributeId}
              AND (av.integer_value NOT IN (".implode(',', $validOptionIds).') OR av.integer_value IS NULL)
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op to preserve customer data
    }
};
