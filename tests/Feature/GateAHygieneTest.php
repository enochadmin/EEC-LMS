<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\CourseAssignment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\ModuleCompletionApproval;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\RetakeRequest;
use App\Models\TrainingModule;
use App\Models\User;
use App\Models\UserAnswer;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GateAHygieneTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private User $owner;
    private User $otherInstructor;
    private User $learner;
    private TrainingModule $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->category = Category::create(['name' => 'Engineering']);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('instructor');

        $this->otherInstructor = User::factory()->create();
        $this->otherInstructor->assignRole('instructor');

        $this->learner = User::factory()->create();
        $this->learner->assignRole('learner');

        $this->module = TrainingModule::create([
            'title' => 'Bridge Inspection',
            'category_id' => $this->category->id,
            'created_by' => $this->owner->id,
            'status' => 'published',
            'course_type' => 'free',
        ]);

        AssignedModule::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->owner->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_unrelated_instructor_cannot_approve_or_reject_lesson_completion(): void
    {
        $lesson = Lesson::create([
            'training_module_id' => $this->module->id,
            'title' => 'Lesson 1',
            'created_by' => $this->owner->id,
        ]);

        $completion = LessonCompletion::create([
            'user_id' => $this->learner->id,
            'training_module_id' => $this->module->id,
            'lesson_id' => $lesson->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->otherInstructor)
            ->patch(route('lesson-completions.approve', $completion))
            ->assertForbidden();

        $this->actingAs($this->otherInstructor)
            ->patch(route('lesson-completions.reject', $completion), ['reason' => 'Not yours'])
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->patch(route('lesson-completions.approve', $completion))
            ->assertRedirect();

        $this->assertSame('approved', $completion->fresh()->status);
    }

    public function test_lesson_approval_does_not_open_module_completion_when_required_coursework_is_unpassed(): void
    {
        $this->module->update(['assignment_submission_required' => true]);

        CourseAssignment::create([
            'training_module_id' => $this->module->id,
            'created_by' => $this->owner->id,
            'title' => 'Field Report',
            'due_at' => now()->addWeek(),
        ]);

        $lesson = Lesson::create([
            'training_module_id' => $this->module->id,
            'title' => 'Only Lesson',
            'created_by' => $this->owner->id,
        ]);

        $completion = LessonCompletion::create([
            'user_id' => $this->learner->id,
            'training_module_id' => $this->module->id,
            'lesson_id' => $lesson->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->owner)
            ->patch(route('lesson-completions.approve', $completion))
            ->assertRedirect();

        $this->assertDatabaseMissing('module_completion_approvals', [
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
        ]);
    }

    public function test_retake_requests_enforce_role_enrollment_and_course_scoping(): void
    {
        $unenrolledLearner = User::factory()->create();
        $unenrolledLearner->assignRole('learner');

        $this->actingAs($this->learner)
            ->get(route('retake-requests.index'))
            ->assertForbidden();

        $this->actingAs($unenrolledLearner)
            ->post(route('retake-requests.store'), [
                'requestable_type' => 'module',
                'requestable_id' => $this->module->id,
                'reason' => 'Please reset',
            ])
            ->assertForbidden();

        $retake = RetakeRequest::create([
            'user_id' => $this->learner->id,
            'requestable_type' => TrainingModule::class,
            'requestable_id' => $this->module->id,
            'status' => 'pending',
            'reason' => 'Need another try',
        ]);

        $this->actingAs($this->otherInstructor)
            ->patch(route('retake-requests.approve', $retake))
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->patch(route('retake-requests.approve', $retake))
            ->assertRedirect();

        $this->assertSame('approved', $retake->fresh()->status);
    }

    public function test_unrelated_instructor_cannot_mark_assignment_complete_or_manage_foreign_quiz_questions(): void
    {
        $this->actingAs($this->otherInstructor)
            ->post(route('assignments.complete', [$this->module, $this->learner]))
            ->assertForbidden();

        $quiz = Quiz::create([
            'training_module_id' => $this->module->id,
            'title' => 'Safety Quiz',
            'passing_score' => 70,
        ]);

        $question = Question::create([
            'quiz_id' => $quiz->id,
            'question' => 'Explain lock-out tag-out.',
            'points' => 10,
        ]);

        $answer = UserAnswer::create([
            'user_id' => $this->learner->id,
            'question_id' => $question->id,
            'text_answer' => 'Isolate power first.',
        ]);

        $this->actingAs($this->otherInstructor)
            ->get(route('quizzes.edit', $quiz))
            ->assertForbidden();

        $this->actingAs($this->otherInstructor)
            ->post(route('questions.store', $quiz), [
                'question' => 'Injected question',
                'points' => 5,
                'type' => 'short',
            ])
            ->assertForbidden();

        $this->actingAs($this->otherInstructor)
            ->delete(route('questions.destroy', $question))
            ->assertForbidden();

        $this->actingAs($this->otherInstructor)
            ->post(route('answers.grade', $answer), ['points_awarded' => 10])
            ->assertForbidden();
    }
}
