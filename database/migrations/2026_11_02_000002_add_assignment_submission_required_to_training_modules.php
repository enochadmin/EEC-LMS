<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('training_modules', 'assignment_submission_required')) {
            Schema::table('training_modules', function (Blueprint $table) {
                $table->boolean('assignment_submission_required')->default(false)->after('course_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('training_modules', 'assignment_submission_required')) {
            Schema::table('training_modules', function (Blueprint $table) {
                $table->dropColumn('assignment_submission_required');
            });
        }
    }
};
