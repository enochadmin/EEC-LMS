<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Repair installations where the earlier migration was recorded without its column. */
    public function up(): void
    {
        if (Schema::hasTable('module_progress') && ! Schema::hasColumn('module_progress', 'first_opened_at')) {
            Schema::table('module_progress', function (Blueprint $table) {
                $table->timestamp('first_opened_at')->nullable()->after('last_accessed_at');
            });
        }
    }

    public function down(): void
    {
        // The original feature migration owns this column; keep rollback idempotent.
    }
};
