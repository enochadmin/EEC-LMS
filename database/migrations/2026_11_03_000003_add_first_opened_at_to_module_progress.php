<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('module_progress', 'first_opened_at')) {
            Schema::table('module_progress', function (Blueprint $table) {
                $table->timestamp('first_opened_at')->nullable()->after('last_accessed_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('module_progress', 'first_opened_at')) {
            Schema::table('module_progress', function (Blueprint $table) {
                $table->dropColumn('first_opened_at');
            });
        }
    }
};
