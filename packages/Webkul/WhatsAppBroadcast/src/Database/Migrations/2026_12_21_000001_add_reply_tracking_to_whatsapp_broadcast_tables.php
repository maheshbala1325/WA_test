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
        if (Schema::hasTable('whatsapp_broadcast_campaigns') && ! Schema::hasColumn('whatsapp_broadcast_campaigns', 'replied_count')) {
            Schema::table('whatsapp_broadcast_campaigns', function (Blueprint $table) {
                $table->unsignedInteger('replied_count')->default(0)->after('read_count');
            });
        }

        if (Schema::hasTable('whatsapp_broadcast_logs')) {
            Schema::table('whatsapp_broadcast_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('whatsapp_broadcast_logs', 'replied_at')) {
                    $table->timestamp('replied_at')->nullable()->after('read_at')->index();
                }

                if (! Schema::hasColumn('whatsapp_broadcast_logs', 'reply_message_id')) {
                    $table->string('reply_message_id', 191)->nullable()->after('replied_at');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('whatsapp_broadcast_logs')) {
            Schema::table('whatsapp_broadcast_logs', function (Blueprint $table) {
                if (Schema::hasColumn('whatsapp_broadcast_logs', 'reply_message_id')) {
                    $table->dropColumn('reply_message_id');
                }

                if (Schema::hasColumn('whatsapp_broadcast_logs', 'replied_at')) {
                    $table->dropColumn('replied_at');
                }
            });
        }

        if (Schema::hasTable('whatsapp_broadcast_campaigns') && Schema::hasColumn('whatsapp_broadcast_campaigns', 'replied_count')) {
            Schema::table('whatsapp_broadcast_campaigns', function (Blueprint $table) {
                $table->dropColumn('replied_count');
            });
        }
    }
};
