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
        if (! Schema::hasColumn('whatsapp_broadcast_campaigns', 'template_components')) {
            Schema::table('whatsapp_broadcast_campaigns', function (Blueprint $table) {
                $table->json('template_components')->nullable()->after('template_language');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('whatsapp_broadcast_campaigns', 'template_components')) {
            Schema::table('whatsapp_broadcast_campaigns', function (Blueprint $table) {
                $table->dropColumn('template_components');
            });
        }
    }
};
