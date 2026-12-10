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
        if (Schema::hasTable('lead_import_batches')) {
            Schema::table('lead_import_batches', function (Blueprint $table) {
                if (! Schema::hasColumn('lead_import_batches', 'status')) {
                    $table->string('status')->default('completed')->after('total_records');
                }
                if (! Schema::hasColumn('lead_import_batches', 'created_count')) {
                    $table->integer('created_count')->default(0)->after('status');
                }
                if (! Schema::hasColumn('lead_import_batches', 'skipped_count')) {
                    $table->integer('skipped_count')->default(0)->after('created_count');
                }
                if (! Schema::hasColumn('lead_import_batches', 'error_message')) {
                    $table->text('error_message')->nullable()->after('skipped_count');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lead_import_batches')) {
            Schema::table('lead_import_batches', function (Blueprint $table) {
                $columns = ['status', 'created_count', 'skipped_count', 'error_message'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('lead_import_batches', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
