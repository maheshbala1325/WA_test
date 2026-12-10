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
        if (Schema::hasTable('crm_notifications')) {
            Schema::table('crm_notifications', function (Blueprint $table) {
                if (! Schema::hasColumn('crm_notifications', 'message_count')) {
                    $table->unsignedInteger('message_count')->default(1)->after('message');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('crm_notifications')) {
            Schema::table('crm_notifications', function (Blueprint $table) {
                if (Schema::hasColumn('crm_notifications', 'message_count')) {
                    $table->dropColumn('message_count');
                }
            });
        }
    }
};
