<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->string('course_type')->default('free')->after('status');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreignId('lesson_id')->nullable()->after('training_module_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lesson_id');
        });
        Schema::table('training_modules', fn (Blueprint $table) => $table->dropColumn('course_type'));
    }
};
