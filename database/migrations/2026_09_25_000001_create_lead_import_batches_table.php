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
        if (! Schema::hasTable('lead_import_batches')) {
            Schema::create('lead_import_batches', function (Blueprint $table) {
                $table->id();
                $table->string('file_name');
                $table->integer('lead_pipeline_id')->unsigned()->nullable();
                $table->integer('user_id')->unsigned()->nullable();
                $table->integer('total_records')->default(0);
                $table->timestamps();

                $table->foreign('lead_pipeline_id')->references('id')->on('lead_pipelines')->nullOnDelete();
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('leads', 'import_batch_id')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->foreignId('import_batch_id')
                    ->nullable()
                    ->after('lead_pipeline_stage_id')
                    ->constrained('lead_import_batches')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('leads', 'import_batch_id')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->dropForeign(['import_batch_id']);
                $table->dropColumn('import_batch_id');
            });
        }

        Schema::dropIfExists('lead_import_batches');
    }
};
