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
        if (! Schema::hasTable('voip_calls')) {
            Schema::create('voip_calls', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('lead_id')->nullable();
                $table->unsignedInteger('person_id')->nullable();
                $table->unsignedInteger('user_id')->nullable();
                $table->string('from_number')->nullable();
                $table->string('to_number')->nullable();
                $table->string('direction')->default('outbound'); // inbound, outbound
                $table->string('status')->default('initiated');   // initiated, ringing, answered, completed, missed, busy, failed
                $table->integer('duration')->default(0);          // in seconds
                $table->text('recording_url')->nullable();
                $table->text('notes')->nullable();
                $table->string('asterisk_call_id')->nullable();
                $table->json('additional')->nullable();
                $table->timestamps();

                $table->foreign('lead_id')->references('id')->on('leads')->onDelete('set null');
                $table->foreign('person_id')->references('id')->on('persons')->onDelete('set null');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('voip_calls');
    }
};
