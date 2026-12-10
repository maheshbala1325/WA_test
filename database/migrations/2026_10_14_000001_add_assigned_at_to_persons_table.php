<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            if (! Schema::hasColumn('persons', 'assigned_at')) {
                $table->timestamp('assigned_at')->nullable()->after('user_id');
            }
        });

        // Backfill existing assigned persons with their updated_at or created_at timestamp
        DB::table('persons')
            ->whereNotNull('user_id')
            ->whereNull('assigned_at')
            ->update([
                'assigned_at' => DB::raw('COALESCE(updated_at, created_at, NOW())'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('persons', function (Blueprint $table) {
            if (Schema::hasColumn('persons', 'assigned_at')) {
                $table->dropColumn('assigned_at');
            }
        });
    }
};
