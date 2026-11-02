<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\ModuleProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;
    private User $assignedLearner;
    private User $availableLearner;
    private TrainingModule $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $category = Category::create(['name' => 'Assignments']);
        $this->instructor = User::factory()->create();
        $this->instructor->assignRole('instructor');
        $this->assignedLearner = User::factory()->create(['name' => 'Already Enrolled']);
        $this->assignedLearner->assignRole('learner');
        $this->availableLearner = User::factory()->create(['name' => 'Available Learner']);
        $this->availableLearner->assignRole('learner');
        $this->module = TrainingModule::create([
            'title' => 'Safety Course', 'category_id' => $category->id,
            'created_by' => $this->instructor->id, 'status' => 'published',
        ]);
        AssignedModule::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->assignedLearner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_assignment_page_excludes_current_learners_and_shows_progress_and_quiz_performance(): void
    {
        $quiz = Quiz::create(['training_module_id' => $this->module->id, 'title' => 'Safety quiz']);
        ModuleProgress::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->assignedLearner->id,
            'completed_lessons' => 1, 'total_lessons' => 2,
            'completed_quizzes' => 0, 'total_quizzes' => 1,
            'lesson_percentage' => 50, 'quiz_percentage' => 0, 'percentage' => 33.33,
        ]);
        QuizAttempt::create(['user_id' => $this->assignedLearner->id, 'quiz_id' => $quiz->id, 'score' => 80, 'status' => 'failed']);
        QuizAttempt::create(['user_id' => $this->assignedLearner->id, 'quiz_id' => $quiz->id, 'score' => 90, 'status' => 'passed']);

        $response = $this->actingAs($this->instructor)->get(route('modules.assign.index', $this->module))->assertOk();
        $availableIds = $response->viewData('users')->pluck('id')->all();
        $this->assertContains($this->availableLearner->id, $availableIds);
        $this->assertNotContains($this->assignedLearner->id, $availableIds);
        $this->assertSame(90.0, $response->viewData('assignments')->first()->performance_score);
        $response->assertSee('Already Enrolled')->assertSee('33%')->assertSee('90.0%')->assertSee('Learner overview');
    }

    public function test_instructor_can_assign_multiple_learners_in_one_request_without_duplicate_enrollments(): void
    {
        $anotherLearner = User::factory()->create();
        $anotherLearner->assignRole('learner');

        $this->actingAs($this->instructor)->post(route('modules.assign', $this->module), [
            'user_ids' => [$this->availableLearner->id, $anotherLearner->id],
        ])->assertRedirect(route('modules.assign.index', $this->module));

        $this->assertDatabaseCount('assigned_modules', 3);
        $this->assertDatabaseHas('assigned_modules', ['training_module_id' => $this->module->id, 'user_id' => $this->availableLearner->id]);
        $this->assertDatabaseHas('assigned_modules', ['training_module_id' => $this->module->id, 'user_id' => $anotherLearner->id]);
    }
}
