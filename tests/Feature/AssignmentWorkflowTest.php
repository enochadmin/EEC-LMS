<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\AssignmentSubmission;
use App\Models\Category;
use App\Models\CourseAssignment;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssignmentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;
    private User $learner;
    private User $peer;
    private Category $category;
    private TrainingModule $module;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->category = Category::create(['name' => 'Coursework']);
        $this->instructor = User::factory()->create();
        $this->instructor->assignRole('instructor');
        $this->learner = User::factory()->create();
        $this->learner->assignRole('learner');
        $this->peer = User::factory()->create();
        $this->peer->assignRole('learner');
        $this->module = TrainingModule::create([
            'title' => 'Course with coursework', 'category_id' => $this->category->id,
            'created_by' => $this->instructor->id, 'status' => 'published',
            'assignment_submission_required' => true, 'peer_feedback_required' => true,
        ]);
        foreach ([$this->learner, $this->peer] as $student) {
            AssignedModule::create(['training_module_id' => $this->module->id, 'user_id' => $student->id, 'assigned_by' => $this->instructor->id]);
        }
    }

    public function test_instructor_can_save_the_course_submission_and_peer_feedback_requirements(): void
    {
        $this->actingAs($this->instructor)->get(route('modules.create.manual'))
            ->assertOk()->assertSee('Require assignment submissions')->assertSee('Require peer feedback');
        $this->actingAs($this->instructor)->get(route('modules.create.template'))
            ->assertOk()->assertSee('Require assignment submissions')->assertSee('Require peer feedback');

        $this->actingAs($this->instructor)->post(route('modules.store'), [
            'title' => 'Required tasks', 'category_id' => $this->category->id,
            'course_type' => 'free', 'assignment_submission_required' => '1', 'peer_feedback_required' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('training_modules', [
            'title' => 'Required tasks', 'assignment_submission_required' => true, 'peer_feedback_required' => true,
        ]);
    }

    public function test_learner_submission_gets_peer_feedback_then_instructor_pass_fail_review(): void
    {
        Storage::fake('local');
        $assignment = CourseAssignment::create([
            'training_module_id' => $this->module->id, 'created_by' => $this->instructor->id,
            'title' => 'Safety plan', 'peer_review_enabled' => true, 'peer_reviews_required' => 1,
            'allowed_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'],
        ]);

        $this->actingAs($this->learner)->get(route('coursework.show', $assignment))->assertOk()->assertSee('Submit assignment');
        $this->actingAs($this->learner)->post(route('coursework.submit', $assignment), [
            'file' => UploadedFile::fake()->create('safety-plan.pdf', 100, 'application/pdf'),
            'learner_note' => 'Please review my plan.',
        ])->assertRedirect();

        $submission = AssignmentSubmission::firstOrFail();
        $this->assertSame('peer_review', $submission->status);
        $review = $submission->peerReviews()->firstOrFail();
        $this->actingAs($this->peer)->get(route('coursework.show', $assignment))->assertOk()->assertSee('Peer review requested');
        $this->actingAs($this->peer)->post(route('peer-reviews.submit', $review), ['feedback' => 'Clear and useful plan.'])->assertRedirect();
        $this->assertSame('instructor_review', $submission->fresh()->status);
        $this->actingAs($this->instructor)->patch(route('peer-reviews.moderate', $review), [
            'status' => 'approved', 'instructor_note' => 'Constructive feedback.',
        ])->assertRedirect();
        $this->assertDatabaseHas('peer_reviews', ['id' => $review->id, 'status' => 'approved']);

        $this->actingAs($this->learner)->post(route('coursework.discuss', $assignment), ['body' => 'Here is my approach.'])->assertRedirect();
        $discussion = $assignment->discussions()->firstOrFail();
        $this->actingAs($this->peer)->post(route('coursework.comments.store', $discussion), ['body' => 'Consider adding a risk summary.'])->assertRedirect();
        $this->assertDatabaseHas('assignment_discussion_comments', ['discussion_id' => $discussion->id, 'body' => 'Consider adding a risk summary.']);

        $this->actingAs($this->instructor)->get(route('coursework.review', $assignment))->assertOk()->assertSee('safety-plan.pdf');
        $this->actingAs($this->instructor)->patch(route('submissions.grade', $submission), [
            'result' => 'pass', 'instructor_feedback' => 'Approved.',
        ])->assertRedirect();
        $this->assertDatabaseHas('assignment_submissions', ['id' => $submission->id, 'status' => 'passed', 'result' => 'pass']);
    }
}
