<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lessons remember who wrote them.
 *
 * Editing is per-lesson, not per-course: an instructor may add lessons to a
 * course they advise for a manager, but a colleague's lessons stay read-only
 * unless an admin steps in. Existing rows inherit the course author.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->foreignId('created_by')
                ->nullable()
                ->after('training_module_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        DB::statement(
            'UPDATE lessons SET created_by = (
                SELECT training_modules.created_by
                FROM training_modules
                WHERE training_modules.id = lessons.training_module_id
            )'
        );
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
    }
};