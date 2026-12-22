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
        if (! Schema::hasTable('whatsapp_templates')) {
            return;
        }

        if (! Schema::hasColumn('whatsapp_templates', 'rejected_reason')) {
            Schema::table('whatsapp_templates', function (Blueprint $table) {
                $table->text('rejected_reason')->nullable()->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('whatsapp_templates') && Schema::hasColumn('whatsapp_templates', 'rejected_reason')) {
            Schema::table('whatsapp_templates', function (Blueprint $table) {
                $table->dropColumn('rejected_reason');
            });
        }
    }
};
