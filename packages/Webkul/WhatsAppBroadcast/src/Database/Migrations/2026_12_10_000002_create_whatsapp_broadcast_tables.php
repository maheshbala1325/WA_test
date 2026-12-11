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
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('meta_template_id')->nullable()->index();
            $table->string('name')->index();
            $table->string('language', 32)->default('en_US');
            $table->string('category', 32)->default('MARKETING');
            $table->string('status', 32)->default('PENDING')->index();
            $table->text('body')->nullable();
            $table->json('components')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['name', 'language']);
        });

        Schema::create('whatsapp_broadcast_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('template_name');
            $table->string('template_language', 32)->default('en_US');
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('delivered_count')->default(0);
            $table->unsignedInteger('read_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->string('status', 32)->default('processing')->index();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('whatsapp_broadcast_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')
                ->constrained('whatsapp_broadcast_campaigns')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('customer_id')->nullable()->index();
            $table->string('customer_name')->nullable();
            $table->string('mobile_number', 32)->index();
            $table->string('wa_message_id')->nullable()->index();
            $table->string('status', 32)->default('queued')->index();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_broadcast_logs');
        Schema::dropIfExists('whatsapp_broadcast_campaigns');
        Schema::dropIfExists('whatsapp_templates');
    }
};
