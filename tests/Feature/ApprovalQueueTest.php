<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\EnrollmentRequest;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\ModuleCompletionApproval;
use App\Models\ModuleProgress;
use App\Models\Quiz;
use App\Models\RetakeRequest;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * All four approval queues share one screen: approve, reject with a reason, and
 * a dated history entry showing who decided.
 */
class ApprovalQueueTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private User $instructor;

    private User $admin;

    private User $learner;

    private TrainingModule $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->category = Category::create(['name' => 'Safety']);

        $this->instructor = $this->user('instructor', 'Selam Instructor');
        $this->admin = $this->user('admin', 'Ada Admin');
        $this->learner = $this->user('learner', 'Amina Learner');

        $this->module = TrainingModule::create([
            'title' => 'Fire Safety',
            'category_id' => $this->category->id,
            'created_by' => $this->instructor->id,
            'status' => 'published',
        ]);

        AssignedModule::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'in_progress',
        ]);

        ModuleProgress::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'percentage' => 100,
        ]);
    }

    private function user(string $role, string $name): User
    {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole($role);

        return $user;
    }

    public function test_rejecting_an_enrolment_requires_and_records_a_reason(): void
    {
        $request = EnrollmentRequest::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);

        // No reason: nothing changes.
        $this->actingAs($this->instructor)
            ->delete(route('enrollment-approvals.reject', $request))
            ->assertSessionHasErrors('reason');

        $this->assertSame('pending', $request->fresh()->status);

        // With a reason: rejected, stamped, attributed.
        $this->actingAs($this->instructor)
            ->delete(route('enrollment-approvals.reject', $request), ['reason' => 'Missing pre-course form'])
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('rejected', $request->status);
        $this->assertSame('Missing pre-course form', $request->decision_reason);
        $this->assertSame($this->instructor->id, $request->decided_by);
        $this->assertNotNull($request->decided_at);
    }

    public function test_approving_an_enrolment_records_the_decision_date(): void
    {
        $request = EnrollmentRequest::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->instructor)
            ->patch(route('enrollment-approvals.approve', $request))
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('approved', $request->status);
        $this->assertSame($this->instructor->id, $request->decided_by);
        $this->assertNotNull($request->decided_at);
    }

    public function test_the_queue_shows_history_for_decided_requests(): void
    {
        $request = EnrollmentRequest::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'status' => 'rejected',
            'decided_by' => $this->admin->id,
            'decided_at' => now()->subDays(2),
            'decision_reason' => 'Enrol through your manager',
        ]);

        $this->actingAs($this->admin)
            ->get(route('enrollment-approvals.index', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('Amina Learner')
            ->assertSee('Enrol through your manager')
            ->assertSee('Ada Admin')
            ->assertSee($request->decided_at->format('j M Y'));
    }

    public function test_completion_approval_reject_requires_a_reason(): void
    {
        $approval = ModuleCompletionApproval::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->instructor)
            ->patch(route('module-approvals.reject', $approval))
            ->assertSessionHasErrors('reason');

        $this->assertSame('pending', $approval->fresh()->status);

        $this->actingAs($this->instructor)
            ->patch(route('module-approvals.reject', $approval), ['reason' => 'Quiz three was not passed'])
            ->assertRedirect();

        $approval->refresh();
        $this->assertSame('rejected', $approval->status);
        $this->assertSame('Quiz three was not passed', $approval->notes);
        $this->assertSame($this->instructor->id, $approval->approved_by);
    }

    public function test_lesson_approval_queue_lists_submissions_with_review_history(): void
    {
        $lesson = Lesson::create([
            'training_module_id' => $this->module->id,
            'created_by' => $this->instructor->id,
            'title' => 'Harness basics',
            'content' => 'Body',
            'order' => 1,
            'estimated_minutes' => 15,
        ]);

        LessonCompletion::create([
            'user_id' => $this->learner->id,
            'training_module_id' => $this->module->id,
            'lesson_id' => $lesson->id,
            'status' => 'rejected',
            'rejection_reason' => 'Watch the demo again',
            'reviewed_by' => $this->instructor->id,
            'reviewed_at' => now()->subDay(),
        ]);

        $this->actingAs($this->instructor)
            ->get(route('lesson-approvals.index', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('Harness basics')
            ->assertSee('Watch the demo again')
            ->assertSee('Selam Instructor');
    }

    public function test_retake_requests_are_decided_with_a_reason_and_history(): void
    {
        $quiz = Quiz::create([
            'training_module_id' => $this->module->id,
            'title' => 'Fire Safety check',
            'passing_score' => 70,
        ]);

        $retake = RetakeRequest::create([
            'user_id' => $this->learner->id,
            'requestable_type' => Quiz::class,
            'requestable_id' => $quiz->id,
            'reason' => 'I was ill that day',
            'status' => 'pending',
        ]);

        $this->actingAs($this->instructor)
            ->get(route('retake-requests.index'))
            ->assertOk()
            ->assertSee('Fire Safety check')
            ->assertSee('I was ill that day');

        $this->actingAs($this->instructor)
            ->patch(route('retake-requests.reject', $retake))
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->instructor)
            ->patch(route('retake-requests.reject', $retake), ['reason' => 'One retake per term'])
            ->assertRedirect();

        $retake->refresh();
        $this->assertSame('rejected', $retake->status);
        $this->assertSame('One retake per term', $retake->decision_reason);
        $this->assertNotNull($retake->approved_at);
    }

    public function test_a_learner_cannot_decide_anything(): void
    {
        $request = EnrollmentRequest::create([
            'training_module_id' => $this->module->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->learner)
            ->delete(route('enrollment-approvals.reject', $request), ['reason' => 'nope'])
            ->assertForbidden();

        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_the_discover_page_toggles_between_list_and_cards(): void
    {
        TrainingModule::create([
            'title' => 'Working at Height',
            'category_id' => $this->category->id,
            'created_by' => $this->instructor->id,
            'status' => 'published',
        ]);

        $this->actingAs($this->learner)
            ->get(route('discover.index'))
            ->assertOk()
            ->assertSee('List view')
            ->assertSee('Card view')
            ->assertSee('View course');

        $this->actingAs($this->learner)
            ->get(route('discover.index', ['view' => 'grid']))
            ->assertOk()
            ->assertSee('Working at Height')
            ->assertSee('View course')
            ->assertSee('View course', false);
    }
}
