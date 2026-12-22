<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_messages')) {
            return;
        }

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            if (! Schema::hasIndex('whatsapp_messages', 'wa_msg_created_at_idx')) {
                $table->index('created_at', 'wa_msg_created_at_idx');
            }

            if (! Schema::hasIndex('whatsapp_messages', 'wa_msg_to_number_idx')) {
                $table->index('to_number', 'wa_msg_to_number_idx');
            }

            if (! Schema::hasIndex('whatsapp_messages', 'wa_msg_dir_created_idx')) {
                $table->index(['direction', 'created_at'], 'wa_msg_dir_created_idx');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('whatsapp_messages')) {
            return;
        }

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            if (Schema::hasIndex('whatsapp_messages', 'wa_msg_dir_created_idx')) {
                $table->dropIndex('wa_msg_dir_created_idx');
            }

            if (Schema::hasIndex('whatsapp_messages', 'wa_msg_to_number_idx')) {
                $table->dropIndex('wa_msg_to_number_idx');
            }

            if (Schema::hasIndex('whatsapp_messages', 'wa_msg_created_at_idx')) {
                $table->dropIndex('wa_msg_created_at_idx');
            }
        });
    }
};
