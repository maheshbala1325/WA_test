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
        if (! Schema::hasTable('lead_viewers')) {
            Schema::create('lead_viewers', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('lead_id')->unsigned()->index();
                $table->integer('user_id')->unsigned()->index();
                $table->string('user_name')->nullable();
                $table->timestamp('last_heartbeat')->useCurrent();
                $table->timestamps();

                $table->unique(['lead_id', 'user_id']);
                $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lead_viewers');
    }
};
