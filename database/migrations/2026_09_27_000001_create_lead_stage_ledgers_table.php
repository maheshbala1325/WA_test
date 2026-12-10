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
        if (! Schema::hasTable('lead_stage_ledgers')) {
            Schema::create('lead_stage_ledgers', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('lead_id')->index();
                $table->string('lead_title')->nullable();
                $table->unsignedInteger('lead_pipeline_id')->nullable()->index();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->string('agent_name')->default('System');
                $table->unsignedInteger('previous_stage_id')->nullable();
                $table->string('previous_stage_name')->nullable();
                $table->unsignedInteger('current_stage_id')->index();
                $table->string('current_stage_name');
                $table->timestamps();

                $table->index(['lead_pipeline_id', 'created_at']);
                $table->index(['user_id', 'created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lead_stage_ledgers');
    }
};
