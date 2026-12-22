<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_broadcast_campaigns')) {
            Schema::table('whatsapp_broadcast_campaigns', function (Blueprint $table) {
                if (! Schema::hasIndex('whatsapp_broadcast_campaigns', 'wa_bc_created_at_idx')) {
                    $table->index('created_at', 'wa_bc_created_at_idx');
                }
            });
        }

        if (Schema::hasTable('whatsapp_broadcast_logs')) {
            Schema::table('whatsapp_broadcast_logs', function (Blueprint $table) {
                if (! Schema::hasIndex('whatsapp_broadcast_logs', 'wa_bl_campaign_status_idx')) {
                    $table->index(['campaign_id', 'status'], 'wa_bl_campaign_status_idx');
                }

                if (! Schema::hasIndex('whatsapp_broadcast_logs', 'wa_bl_sent_at_idx')) {
                    $table->index('sent_at', 'wa_bl_sent_at_idx');
                }

                if (! Schema::hasIndex('whatsapp_broadcast_logs', 'wa_bl_delivered_at_idx')) {
                    $table->index('delivered_at', 'wa_bl_delivered_at_idx');
                }

                if (! Schema::hasIndex('whatsapp_broadcast_logs', 'wa_bl_read_at_idx')) {
                    $table->index('read_at', 'wa_bl_read_at_idx');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('whatsapp_broadcast_logs')) {
            Schema::table('whatsapp_broadcast_logs', function (Blueprint $table) {
                foreach ([
                    'wa_bl_read_at_idx',
                    'wa_bl_delivered_at_idx',
                    'wa_bl_sent_at_idx',
                    'wa_bl_campaign_status_idx',
                ] as $index) {
                    if (Schema::hasIndex('whatsapp_broadcast_logs', $index)) {
                        $table->dropIndex($index);
                    }
                }
            });
        }

        if (Schema::hasTable('whatsapp_broadcast_campaigns')) {
            Schema::table('whatsapp_broadcast_campaigns', function (Blueprint $table) {
                if (Schema::hasIndex('whatsapp_broadcast_campaigns', 'wa_bc_created_at_idx')) {
                    $table->dropIndex('wa_bc_created_at_idx');
                }
            });
        }
    }
};
