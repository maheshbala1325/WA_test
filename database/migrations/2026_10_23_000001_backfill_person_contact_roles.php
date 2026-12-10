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

        // 1. Attribute ID for contact_role
        $attributeId = DB::table('attributes')
            ->where('code', 'contact_role')
            ->where('entity_type', 'persons')
            ->value('id') ?? 81;

        // 2. Option IDs
        $customerOptionId = DB::table('attribute_options')
            ->where('attribute_id', $attributeId)
            ->where('name', 'Customer')
            ->value('id') ?? 57;

        $partnerOptionId = DB::table('attribute_options')
            ->where('attribute_id', $attributeId)
            ->where('name', 'Partner')
            ->value('id') ?? 58;

        // 3. Insert Partner role (58) for contacts with partner code prefix
        DB::statement("
            INSERT INTO {$tablePrefix}attribute_values (entity_id, entity_type, attribute_id, integer_value)
            SELECT p.id, 'persons', {$attributeId}, {$partnerOptionId}
            FROM {$tablePrefix}persons p
            LEFT JOIN {$tablePrefix}attribute_values av 
                ON p.id = av.entity_id 
                AND av.entity_type = 'persons' 
                AND av.attribute_id = {$attributeId}
            WHERE av.id IS NULL
              AND (p.contact_code LIKE 'P_%' OR p.contact_code LIKE 'PTR-%' OR p.contact_code LIKE '%PARTNER%')
        ");

        // 4. Insert Customer role (57) for all other contacts missing a contact_role
        DB::statement("
            INSERT INTO {$tablePrefix}attribute_values (entity_id, entity_type, attribute_id, integer_value)
            SELECT p.id, 'persons', {$attributeId}, {$customerOptionId}
            FROM {$tablePrefix}persons p
            LEFT JOIN {$tablePrefix}attribute_values av 
                ON p.id = av.entity_id 
                AND av.entity_type = 'persons' 
                AND av.attribute_id = {$attributeId}
            WHERE av.id IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op to preserve customer data
    }
};
