<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\LearningTimeLog;
use App\Models\Lesson;
use App\Models\ModuleProgress;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The content screens: catalogue, lessons, quizzes and the assignment
 * overview. Most of these assertions lock down *who may edit what*.
 */
class ContentViewsTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private User $instructor;

    private User $otherInstructor;

    private User $admin;

    private User $learner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->category = Category::create(['name' => 'Safety']);

        $this->instructor = $this->user('instructor', 'Selam Instructor');
        $this->otherInstructor = $this->user('instructor', 'Other Instructor');
        $this->admin = $this->user('admin', 'Ada Admin');
        $this->learner = $this->user('learner', 'Amina Learner');
    }

    private function user(string $role, string $name): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole($role);

        return $user;
    }

    private function module(string $title, ?User $author = null, string $status = 'published'): TrainingModule
    {
        return TrainingModule::create([
            'title' => $title,
            'category_id' => $this->category->id,
            'created_by' => ($author ?? $this->instructor)->id,
            'status' => $status,
        ]);
    }

    private function lesson(TrainingModule $module, string $title, ?User $author = null): Lesson
    {
        return Lesson::create([
            'training_module_id' => $module->id,
            'created_by' => $author?->id,
            'title' => $title,
            'content' => 'Body copy',
            'order' => 1,
            'estimated_minutes' => 20,
        ]);
    }

    public function test_a_learner_can_read_a_course_brochure_and_request_a_place(): void
    {
        $module = $this->module('Working at Height');
        $this->lesson($module, 'Harness basics');

        $this->actingAs($this->learner)
            ->get(route('discover.show', $module))
            ->assertOk()
            ->assertSee('Working at Height')
            ->assertSee('Syllabus')
            ->assertSee('Harness basics')
            ->assertSee('Request enrolment');
    }

    public function test_an_enrolled_learner_is_sent_to_the_course_itself(): void
    {
        $module = $this->module('Working at Height');

        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'assigned',
        ]);

        $this->actingAs($this->learner)
            ->get(route('discover.show', $module))
            ->assertRedirect(route('modules.show', $module));
    }

    public function test_an_unpublished_course_is_not_browsable(): void
    {
        $module = $this->module('Draft Course', null, 'draft');

        $this->actingAs($this->learner)
            ->get(route('discover.show', $module))
            ->assertNotFound();
    }

    public function test_the_lesson_index_groups_by_course_and_hides_other_instructors_courses(): void
    {
        $mine = $this->module('My Course');
        $this->lesson($mine, 'My Lesson');

        $theirs = $this->module('Their Course', $this->otherInstructor);
        $this->lesson($theirs, 'Their Lesson');

        $this->actingAs($this->instructor)
            ->get(route('lessons.index'))
            ->assertOk()
            ->assertSee('My Course')
            ->assertSee('My Lesson')
            ->assertDontSee('Their Lesson');

        // The admin sees every course.
        $this->actingAs($this->admin)
            ->get(route('lessons.index'))
            ->assertOk()
            ->assertSee('My Lesson')
            ->assertSee('Their Lesson');
    }

    public function test_an_instructor_cannot_edit_a_colleagues_lesson(): void
    {
        $shared = $this->module('Shared Course');
        $foreign = $this->lesson($shared, 'Written by someone else', $this->otherInstructor);

        $this->actingAs($this->instructor)
            ->get(route('lessons.edit', $foreign))
            ->assertForbidden();

        // The author and an admin still can.
        $this->actingAs($this->otherInstructor)
            ->get(route('lessons.edit', $foreign))
            ->assertOk();
    }

    public function test_an_advisor_can_edit_lessons_of_a_course_they_advise(): void
    {
        $module = $this->module('Advised Course', $this->otherInstructor);
        $lesson = $this->lesson($module, 'Advised lesson', $this->otherInstructor);

        $module->advisors()->attach($this->instructor->id, ['assigned_by' => $this->admin->id]);

        $this->actingAs($this->instructor)
            ->get(route('lessons.edit', $lesson))
            ->assertOk();
    }

    public function test_the_quiz_index_groups_by_course_and_reports_attempts(): void
    {
        $module = $this->module('Fire Safety');
        $lesson = $this->lesson($module, 'Extinguishers');
        $quiz = Quiz::create([
            'training_module_id' => $module->id,
            'lesson_id' => $lesson->id,
            'title' => 'Extinguisher check',
            'passing_score' => 70,
        ]);

        Question::create([
            'quiz_id' => $quiz->id,
            'question' => 'Where should the extinguisher live?',
            'points' => 1,
        ]);

        QuizAttempt::create([
            'user_id' => $this->learner->id,
            'quiz_id' => $quiz->id,
            'score' => 80,
            'status' => 'passed',
            'attempt_number' => 1,
            'submitted_at' => now(),
        ]);

        QuizAttempt::create([
            'user_id' => $this->learner->id,
            'quiz_id' => $quiz->id,
            'score' => 40,
            'status' => 'failed',
            'attempt_number' => 2,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->instructor)
            ->get(route('quizzes.index'))
            ->assertOk()
            ->assertSee('Fire Safety')
            ->assertSee('Extinguisher check')
            ->assertSee('Extinguishers')
            ->assertSee('Borderline')
            ->assertSee('1 passed');
    }

    public function test_a_quiz_without_questions_is_flagged(): void
    {
        $module = $this->module('Empty Quiz Course');
        Quiz::create([
            'training_module_id' => $module->id,
            'title' => 'Unwritten quiz',
            'passing_score' => 70,
        ]);

        $this->actingAs($this->instructor)
            ->get(route('quizzes.index'))
            ->assertOk()
            ->assertSee('No questions yet');
    }

    public function test_the_assignment_overview_groups_learners_under_their_course(): void
    {
        $module = $this->module('Fire Safety');
        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'in_progress',
        ]);
        ModuleProgress::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'percentage' => 45,
        ]);

        $this->actingAs($this->instructor)
            ->get(route('assignments.overview'))
            ->assertOk()
            ->assertSee('Fire Safety')
            ->assertSee('Amina Learner')
            ->assertSee('45%');
    }

    public function test_learners_cannot_open_the_assignment_overview(): void
    {
        $this->actingAs($this->learner)
            ->get(route('assignments.overview'))
            ->assertForbidden();
    }

    public function test_the_profile_shows_where_the_time_went(): void
    {
        $module = $this->module('Fire Safety');
        LearningTimeLog::create([
            'user_id' => $this->learner->id,
            'training_module_id' => $module->id,
            'lesson_id' => 0,
            'seconds' => 3600,
            'tracked_on' => now()->toDateString(),
        ]);

        $this->actingAs($this->learner)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Where your time goes')
            ->assertSee('Fire Safety')
            ->assertSee('60 min');
    }
}