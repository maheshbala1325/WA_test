<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku')->nullable()->change();
            $table->string('partner_name')->nullable()->after('name');
            $table->decimal('chit_value', 15, 2)->nullable()->after('partner_name');
            $table->string('chit_type')->nullable()->after('chit_value');
            $table->string('auction_method')->nullable()->after('chit_type');
            $table->date('start_date')->nullable()->after('auction_method');
            $table->decimal('max_ceiling_value', 15, 2)->nullable()->after('start_date');
            $table->decimal('min_ceiling_value', 15, 2)->nullable()->after('max_ceiling_value');
            $table->string('auura_scheme_id')->nullable()->index()->after('min_ceiling_value');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'partner_name',
                'chit_value',
                'chit_type',
                'auction_method',
                'start_date',
                'max_ceiling_value',
                'min_ceiling_value',
                'auura_scheme_id',
            ]);
        });
    }
};
