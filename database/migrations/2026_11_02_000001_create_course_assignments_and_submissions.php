<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_modules', function (Blueprint $table) {
            $table->boolean('peer_feedback_required')->default(false)->after('course_type');
        });

        Schema::create('course_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_module_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->longText('instructions')->nullable();
            $table->dateTime('due_at')->nullable();
            $table->json('allowed_extensions')->default('["pdf","doc","docx","xls","xlsx","ppt","pptx"]');
            $table->boolean('peer_review_enabled')->default(false);
            $table->unsignedTinyInteger('peer_reviews_required')->default(1);
            $table->timestamps();
            $table->index(['training_module_id', 'due_at']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('learner_id')->constrained('users')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_filename');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('file_size');
            $table->text('learner_note')->nullable();
            $table->enum('status', ['submitted', 'peer_review', 'instructor_review', 'passed', 'failed'])->default('submitted');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('result', ['pass', 'fail'])->nullable();
            $table->text('instructor_feedback')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['course_assignment_id', 'learner_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('peer_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['assigned', 'submitted', 'approved', 'rejected'])->default('assigned');
            $table->text('feedback')->nullable();
            $table->foreignId('reviewed_by_instructor')->nullable()->constrained('users')->nullOnDelete();
            $table->text('instructor_note')->nullable();
            $table->dateTime('instructor_reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_submission_id', 'reviewer_id']);
            $table->index(['reviewed_by_instructor', 'status']);
        });

        Schema::create('assignment_discussions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_submission_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->longText('body');
            $table->boolean('is_instructor_only')->default(false);
            $table->timestamps();
            $table->index(['course_assignment_id', 'created_at']);
        });

        Schema::create('assignment_discussion_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discussion_id')->constrained('assignment_discussions')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_comment_id')->nullable()->constrained('assignment_discussion_comments')->cascadeOnDelete();
            $table->longText('body');
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('moderated_at')->nullable();
            $table->string('moderation_note')->nullable();
            $table->timestamps();
            $table->index(['discussion_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_discussion_comments');
        Schema::dropIfExists('assignment_discussions');
        Schema::dropIfExists('peer_reviews');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('course_assignments');
        Schema::table('training_modules', function (Blueprint $table) {
            $table->dropColumn('peer_feedback_required');
        });
    }
};
