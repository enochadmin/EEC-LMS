<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every approval queue now records the same three things: who decided, when,
 * and why. Lesson completions and module completions already had equivalents;
 * enrollment requests and retake requests gain them here so all four queues can
 * share one review screen and one history format.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollment_requests', function (Blueprint $table) {
            $table->foreignId('decided_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable()->after('decided_by');
            $table->text('decision_reason')->nullable()->after('decided_at');
        });

        Schema::table('retake_requests', function (Blueprint $table) {
            $table->text('decision_reason')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('enrollment_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['decided_at', 'decision_reason']);
        });

        Schema::table('retake_requests', function (Blueprint $table) {
            $table->dropColumn('decision_reason');
        });
    }
};