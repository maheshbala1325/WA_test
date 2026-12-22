<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('crm_notifications')) {
            return;
        }

        Schema::table('crm_notifications', function (Blueprint $table) {
            if (! Schema::hasIndex('crm_notifications', 'crm_notif_user_read_upd_idx')) {
                $table->index(['user_id', 'is_read', 'updated_at'], 'crm_notif_user_read_upd_idx');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('crm_notifications')) {
            return;
        }

        Schema::table('crm_notifications', function (Blueprint $table) {
            if (Schema::hasIndex('crm_notifications', 'crm_notif_user_read_upd_idx')) {
                $table->dropIndex('crm_notif_user_read_upd_idx');
            }
        });
    }
};
