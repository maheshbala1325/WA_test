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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'voip_extension')) {
                $table->string('voip_extension', 30)->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'voip_password')) {
                $table->string('voip_password', 255)->nullable()->after('voip_extension');
            }
            if (! Schema::hasColumn('users', 'voip_enabled')) {
                $table->boolean('voip_enabled')->default(true)->after('voip_password');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'voip_extension')) {
                $table->dropColumn('voip_extension');
            }
            if (Schema::hasColumn('users', 'voip_password')) {
                $table->dropColumn('voip_password');
            }
            if (Schema::hasColumn('users', 'voip_enabled')) {
                $table->dropColumn('voip_enabled');
            }
        });
    }
};
