<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\ModuleProgress;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\RetakeRequest;
use App\Models\TrainingModule;
use App\Models\User;
use App\Models\UserAnswer;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GateBAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;
    private User $learner;
    private TrainingModule $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $category = Category::create(['name' => 'Compliance']);
        $this->instructor = User::factory()->create();
        $this->instructor->assignRole('instructor');

        $this->learner = User::factory()->create();
        $this->learner->assignRole('learner');

        $this->module = TrainingModule::create([
            'title' => 'Safety Protocols',
            'category_id' => $category->id,
            'created_by' => $this->instructor->id,
            'status' => 'published',
            'course_type' => 'free',
        ]);

        AssignedModule::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_written_only_quiz_records_attempt_and_updates_progress_after_manual_grading(): void
    {
        $quiz = Quiz::create([
            'training_module_id' => $this->module->id,
            'title' => 'Written Reflection',
            'passing_score' => 70,
        ]);

        $question = Question::create([
            'quiz_id' => $quiz->id,
            'question' => 'Describe the emergency shutoff sequence.',
            'points' => 10,
        ]);

        $this->actingAs($this->learner)
            ->post(route('quizzes.submit', $quiz), [
                'text_answers' => [
                    $question->id => 'Turn main breaker off, then tag the panel.',
                ],
            ])
            ->assertOk()
            ->assertSee('Pending instructor grading');

        $attempt = QuizAttempt::where('user_id', $this->learner->id)
            ->where('quiz_id', $quiz->id)
            ->first();

        $this->assertNotNull($attempt);
        $this->assertNotNull($attempt->submitted_at);
        $this->assertSame('failed', $attempt->status);

        $answer = UserAnswer::where('user_id', $this->learner->id)
            ->where('question_id', $question->id)
            ->firstOrFail();

        $this->actingAs($this->instructor)
            ->post(route('answers.grade', $answer), ['points_awarded' => 8])
            ->assertRedirect();

        $attempt->refresh();
        $this->assertSame('passed', $attempt->status);
        $this->assertEquals(80.0, $attempt->score);

        $progress = ModuleProgress::where('user_id', $this->learner->id)
            ->where('training_module_id', $this->module->id)
            ->firstOrFail();

        $this->assertEquals(100.0, $progress->percentage);
    }

    public function test_approved_quiz_and_course_retakes_clear_attempts_and_progress(): void
    {
        $lesson = Lesson::create([
            'training_module_id' => $this->module->id,
            'title' => 'Intro',
            'created_by' => $this->instructor->id,
        ]);

        LessonCompletion::create([
            'user_id' => $this->learner->id,
            'training_module_id' => $this->module->id,
            'lesson_id' => $lesson->id,
            'status' => 'approved',
        ]);

        $quiz = Quiz::create([
            'training_module_id' => $this->module->id,
            'title' => 'Capped Quiz',
            'passing_score' => 70,
            'attempts_allowed' => 1,
        ]);

        QuizAttempt::create([
            'user_id' => $this->learner->id,
            'quiz_id' => $quiz->id,
            'score' => 40,
            'status' => 'failed',
            'attempt_number' => 1,
            'started_at' => now()->subMinutes(5),
            'submitted_at' => now()->subMinutes(2),
        ]);

        $quizRetake = RetakeRequest::create([
            'user_id' => $this->learner->id,
            'requestable_type' => Quiz::class,
            'requestable_id' => $quiz->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->instructor)
            ->patch(route('retake-requests.approve', $quizRetake))
            ->assertRedirect();

        $this->assertDatabaseMissing('quiz_attempts', [
            'user_id' => $this->learner->id,
            'quiz_id' => $quiz->id,
        ]);

        // Learner can now open the quiz again.
        $this->actingAs($this->learner)
            ->get(route('quizzes.take', $quiz))
            ->assertOk();

        // Course-level retake resets lesson completions and progress.
        $courseRetake = RetakeRequest::create([
            'user_id' => $this->learner->id,
            'requestable_type' => TrainingModule::class,
            'requestable_id' => $this->module->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->instructor)
            ->patch(route('retake-requests.approve', $courseRetake))
            ->assertRedirect();

        $this->assertDatabaseMissing('lesson_completions', [
            'user_id' => $this->learner->id,
            'lesson_id' => $lesson->id,
        ]);
    }
}
