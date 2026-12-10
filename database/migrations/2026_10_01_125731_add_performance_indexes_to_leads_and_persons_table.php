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
        Schema::table('leads', function (Blueprint $table) {
            $table->index(['user_id', 'id'], 'leads_user_id_id_index');
            $table->index('created_at', 'leads_created_at_index');
            $table->index('title', 'leads_title_index');
        });

        Schema::table('persons', function (Blueprint $table) {
            $table->index('name', 'persons_name_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('name', 'users_name_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('leads_user_id_id_index');
            $table->dropIndex('leads_created_at_index');
            $table->dropIndex('leads_title_index');
        });

        Schema::table('persons', function (Blueprint $table) {
            $table->dropIndex('persons_name_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_name_index');
        });
    }
};
