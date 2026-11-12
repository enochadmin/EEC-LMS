<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks exact lesson open-to-submit sessions and stores completion timing
 * metrics on lesson_completions so instructors can spot instant or rushed
 * lesson completions in the approval queue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_time_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('training_module_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->timestamp('opened_at');
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedInteger('active_seconds')->default(0);
            $table->unsignedInteger('elapsed_seconds')->nullable();
            $table->string('rush_flag', 20)->nullable();
            $table->string('rush_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'lesson_id', 'submitted_at'], 'lts_user_lesson_submitted_idx');
            $table->index(['training_module_id', 'lesson_id'], 'lts_module_lesson_idx');
        });

        Schema::table('lesson_completions', function (Blueprint $table) {
            $table->timestamp('first_opened_at')->nullable()->after('status');
            $table->timestamp('submitted_at')->nullable()->after('first_opened_at');
            $table->unsignedInteger('elapsed_seconds')->nullable()->after('submitted_at');
            $table->unsignedInteger('active_seconds')->default(0)->after('elapsed_seconds');
            $table->string('rush_flag', 20)->nullable()->after('active_seconds');
            $table->string('rush_reason', 255)->nullable()->after('rush_flag');
        });
    }

    public function down(): void
    {
        Schema::table('lesson_completions', function (Blueprint $table) {
            $table->dropColumn([
                'first_opened_at',
                'submitted_at',
                'elapsed_seconds',
                'active_seconds',
                'rush_flag',
                'rush_reason',
            ]);
        });

        Schema::dropIfExists('lesson_time_sessions');
    }
};
