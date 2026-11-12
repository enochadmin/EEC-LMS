<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Allows quiz_attempts.status to store 'pending_review' for short-answer /
 * manually graded quizzes so they route to the Instructor Quiz Approval queue
 * instead of being marked as failed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE quiz_attempts MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'pending_review'");
        } else {
            Schema::table('quiz_attempts', function (Blueprint $table) {
                $table->string('status', 30)->default('pending_review')->change();
            });
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::table('quiz_attempts')->whereNotIn('status', ['passed', 'failed'])->update(['status' => 'failed']);
            DB::statement("ALTER TABLE quiz_attempts MODIFY COLUMN status ENUM('passed', 'failed') NOT NULL");
        }
    }
};
