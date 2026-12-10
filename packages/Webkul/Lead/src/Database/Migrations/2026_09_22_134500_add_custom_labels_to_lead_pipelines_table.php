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
        Schema::table('lead_pipelines', function (Blueprint $table) {
            $table->string('won_value_label')->nullable()->default('Won Value')->after('is_default');
            $table->string('won_date_label')->nullable()->default('Closed At')->after('won_value_label');
            $table->string('lost_reason_label')->nullable()->default('Lost Reason')->after('won_date_label');
            $table->string('lost_date_label')->nullable()->default('Closed At')->after('lost_reason_label');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lead_pipelines', function (Blueprint $table) {
            $table->dropColumn([
                'won_value_label',
                'won_date_label',
                'lost_reason_label',
                'lost_date_label',
            ]);
        });
    }
};
