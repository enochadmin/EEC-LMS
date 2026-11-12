<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\EnrollmentRequest;
use App\Models\ModuleCompletionApproval;
use App\Models\ModuleProgress;
use App\Models\MediaItem;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The learner's profile history: what has been completed, what is in progress
 * and what is still waiting on an instructor. The same completion rows unlock
 * the courses that build on a prerequisite.
 */
class LearningHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    private User $instructor;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->category = Category::create(['name' => 'Safety']);

        $this->instructor = User::factory()->create(['name' => 'Instructor One']);
        $this->instructor->assignRole('instructor');

        $this->learner = User::factory()->create(['name' => 'Learner One']);
        $this->learner->assignRole('learner');
    }

    private function module(string $title): TrainingModule
    {
        return TrainingModule::create([
            'title' => $title,
            'category_id' => $this->category->id,
            'description' => $title . ' description',
            'duration_minutes' => 30,
            'created_by' => $this->instructor->id,
            'status' => 'published',
        ]);
    }

    public function test_history_lists_in_progress_courses_with_combined_task_totals(): void
    {
        $module = $this->module('Manual Handling');

        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'in_progress',
        ]);

        ModuleProgress::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'completed_lessons' => 1,
            'total_lessons' => 2,
            'completed_quizzes' => 1,
            'total_quizzes' => 1,
            'percentage' => 66.67,
        ]);

        $this->actingAs($this->learner)
            ->get(route('profile.history'))
            ->assertOk()
            ->assertSee('Courses in progress')
            ->assertSee('Manual Handling')
            // One lesson + one quiz done out of two lessons + one quiz.
            ->assertSee('2 of 3 tasks done');
    }

    public function test_dashboard_says_start_learning_until_the_learner_opens_the_course(): void
    {
        $module = $this->module('Newly assigned course');
        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'in_progress',
        ]);
        ModuleProgress::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'percentage' => 0,
        ]);

        $this->actingAs($this->learner)->get(route('dashboard'))
            ->assertOk()->assertSee('Start Learning')->assertDontSee('Continue Learning');

        $this->get(route('modules.show', $module))->assertOk();
        $this->get(route('dashboard'))
            ->assertOk()->assertSee('Continue Learning');
    }

    public function test_uploaded_course_video_uses_the_current_host_and_port(): void
    {
        $module = $this->module('Course with a video');
        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'in_progress',
        ]);
        $video = $module->media()->create([
            'kind' => MediaItem::KIND_VIDEO,
            'file_path' => 'modules/videos/sample.mp4',
            'original_name' => 'sample.mp4',
            'mime_type' => 'video/mp4',
            'size_bytes' => 1024,
            'position' => 10,
        ]);
        $this->assertSame('/storage/modules/videos/sample.mp4', $video->url());

        $this->actingAs($this->learner)
            ->withServerVariables(['HTTP_HOST' => 'training.local:8099', 'SERVER_PORT' => 8099])
            ->get(route('modules.show', $module))
            ->assertOk()
            ->assertSee('Playlist');
    }

    public function test_history_lists_pending_enrollment_requests(): void
    {
        $module = $this->module('Fire Warden');

        EnrollmentRequest::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->learner)
            ->get(route('profile.history'))
            ->assertOk()
            ->assertSee('Enrollment requests')
            ->assertSee('Fire Warden')
            ->assertSee('Pending');
    }

    public function test_a_course_marked_complete_without_an_approval_still_appears_in_history(): void
    {
        $module = $this->module('Fire Safety Basics');

        // Legacy / manually completed enrollment: no approval row at all.
        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'completed',
        ]);

        $this->actingAs($this->learner)
            ->get(route('profile.history'))
            ->assertOk()
            ->assertSee('Fire Safety Basics')
            ->assertDontSee('No completed courses yet');
    }

    public function test_an_assignment_only_completion_unlocks_the_dependent_course(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        AssignedModule::create([
            'training_module_id' => $basics->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'completed',
        ]);

        $this->actingAs($this->learner)
            ->post(route('modules.enroll', $advanced))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('enrollment_requests', [
            'training_module_id' => $advanced->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);
    }

    /**
     * Record an approved completion, so the course lands in the learner's
     * history with the date it was signed off.
     */
    private function complete(TrainingModule $module, \DateTimeInterface $when): void
    {
        ModuleCompletionApproval::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learner->id,
            'status' => 'approved',
            'approved_by' => $this->instructor->id,
            'approved_at' => $when,
        ]);
    }

    public function test_the_timeline_puts_the_newest_completion_at_the_top_with_its_date(): void
    {
        $older = $this->module('Fire Safety Basics');
        $newer = $this->module('Fire Warden Advanced');

        $this->complete($older, now()->subMonths(4));
        $this->complete($newer, now()->subDay());

        $response = $this->actingAs($this->learner)->get(route('profile.history'))->assertOk();

        $html = $response->getContent();

        // The rail is drawn, and every completed course has exactly one dot.
        $this->assertStringContainsString('data-learning-timeline', $html);
        $this->assertSame(2, substr_count($html, 'data-timeline-course='));

        // Newest first: the later course must appear above the earlier one.
        $this->assertLessThan(
            strpos($html, $older->title),
            strpos($html, $newer->title),
            'The most recent completion must be rendered above older courses.'
        );

        // Each dot carries the date the course was signed off.
        $response->assertSee(now()->subDay()->format('M d, Y'));
        $response->assertSee(now()->subMonths(4)->format('M d, Y'));
    }

    public function test_the_timeline_marks_where_the_learner_is_now(): void
    {
        $this->complete($this->module('Manual Handling'), now());

        $this->actingAs($this->learner)
            ->get(route('profile.history'))
            ->assertOk()
            ->assertSee('You are here')
            ->assertSee('Newest completion first — earlier courses continue below.')
            ->assertSee('Latest')
            ->assertSee('data-learning-timeline', false);
    }

    public function test_the_profile_page_draws_the_same_timeline_in_compact_form(): void
    {
        $this->complete($this->module('Manual Handling'), now());

        $this->actingAs($this->learner)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('data-learning-timeline', false)
            ->assertSee('Manual Handling')
            // The compact rail still says where the learner stands.
            ->assertSee('You are here');
    }

    public function test_no_timeline_is_drawn_until_a_course_is_completed(): void
    {
        $this->actingAs($this->learner)
            ->get(route('profile.history'))
            ->assertOk()
            ->assertSee('No completed courses yet')
            ->assertDontSee('data-learning-timeline', false);
    }

}
