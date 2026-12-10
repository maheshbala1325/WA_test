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
        if (Schema::hasTable('auura_enquiry_schemes')) {
            Schema::drop('auura_enquiry_schemes');
        }

        Schema::create('auura_enquiry_schemes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('lead_id');
            $table->unsignedInteger('person_id')->nullable();
            $table->string('scheme_id', 100)->nullable();
            $table->string('service_name', 255)->nullable();
            $table->string('plan', 100)->nullable();
            $table->string('status', 50)->default('New');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
            $table->foreign('person_id')->references('id')->on('persons')->onDelete('set null');

            $table->index(['lead_id', 'status']);
            $table->index('scheme_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auura_enquiry_schemes');
    }
};
