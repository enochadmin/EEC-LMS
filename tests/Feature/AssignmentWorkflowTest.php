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

    public function test_course_catalog_details_are_saved_and_shown_to_learners(): void
    {
        $this->actingAs($this->instructor)->post(route('modules.store'), [
            'title' => 'Pavement Analysis',
            'category_id' => $this->category->id,
            'course_type' => 'free',
            'description' => 'A practical pavement engineering course.',
            'training_topics' => "Traffic analysis\nPavement distresses",
            'learning_outcomes' => "Analyze traffic loading\nDesign a pavement structure",
            'methodology' => 'Instructor-led exercises and group discussions.',
            'target_audience' => 'Pavement and materials engineers.',
            'modality' => 'Instructor-led / Online',
            'start_date_description' => 'First Saturday of the month',
            'difficulty_level' => 'Advanced',
            'certificate_description' => 'Certificate of completion',
            'provider_name' => 'ET Online College',
        ])->assertRedirect();

        $course = TrainingModule::where('title', 'Pavement Analysis')->firstOrFail();
        $this->assertSame("Traffic analysis\nPavement distresses", $course->training_topics);
        $this->assertSame('Advanced', $course->difficulty_level);

        $this->actingAs($this->instructor)->get(route('modules.edit', $course))
            ->assertOk()
            ->assertSee('Course information for learners')
            ->assertSee('Traffic analysis');

        $this->actingAs($this->learner)->get(route('modules.show', $course))
            ->assertOk()
            ->assertSee('What to expect')
            ->assertSee('Traffic analysis')
            ->assertSee('Analyze traffic loading')
            ->assertSee('Instructor-led / Online')
            ->assertSee('ET Online College')
            ->assertSee('Certificate of completion');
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
        $this->assertGreaterThan(0, $this->learner->notifications()->count());
        $review = $submission->peerReviews()->firstOrFail();
        $this->actingAs($this->peer)->get(route('coursework.show', $assignment))->assertOk()->assertSee('Peer review requested');
        $this->actingAs($this->peer)->post(route('peer-reviews.submit', $review), ['feedback' => 'Clear and useful plan.'])->assertRedirect();
        $this->assertSame('instructor_review', $submission->fresh()->status);
        $this->assertGreaterThan(0, $this->instructor->notifications()->count());
        $this->actingAs($this->instructor)->patch(route('submissions.grade', $submission), [
            'result' => 'pass', 'instructor_feedback' => 'Approved.',
        ])->assertStatus(422);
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
        $this->assertGreaterThan(0, $this->learner->notifications()->count());
    }

    public function test_instructor_can_publish_an_assignment_brief_with_a_deadline(): void
    {
        Storage::fake('local');
        $dueAt = now()->addDays(4)->startOfHour();

        $this->actingAs($this->instructor)->get(route('coursework.index', $this->module))
            ->assertOk()
            ->assertSee('Questions and instructions')
            ->assertSee('Question sheet attachment')
            ->assertSee('Submission deadline');

        $this->actingAs($this->instructor)->post(route('coursework.store', $this->module), [
            'title' => 'Pavement design exercise',
            'instructions' => 'Complete the traffic analysis and pavement design questions.',
            'due_at' => $dueAt->format('Y-m-d\\TH:i'),
            'peer_review_enabled' => '1',
            'peer_reviews_required' => 1,
            'attachment' => UploadedFile::fake()->create('question-sheet.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $assignment = CourseAssignment::firstOrFail();
        $this->assertSame('question-sheet.pdf', $assignment->attachment_name);
        Storage::disk('local')->assertExists($assignment->attachment_path);
        $this->assertSame(1, $this->learner->notifications()->count());

        $this->actingAs($this->learner)->get(route('coursework.brief.download', $assignment))->assertOk();
    }

    public function test_instructor_can_save_a_lesson_and_quiz_to_their_own_course(): void
    {
        $this->actingAs($this->instructor)->post(route('lessons.store'), [
            'training_module_id' => $this->module->id,
            'title' => 'Traffic analysis lesson',
            'content' => 'Lesson content',
            'order' => 1,
        ])->assertRedirect(route('modules.show', $this->module));

        $this->assertDatabaseHas('lessons', [
            'training_module_id' => $this->module->id,
            'title' => 'Traffic analysis lesson',
        ]);

        $this->actingAs($this->instructor)->post(route('quizzes.store'), [
            'training_module_id' => $this->module->id,
            'title' => 'Traffic analysis quiz',
            'passing_score' => 70,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('quizzes', [
            'training_module_id' => $this->module->id,
            'title' => 'Traffic analysis quiz',
        ]);
    }

    public function test_assignment_creation_explains_when_course_assignment_settings_are_disabled(): void
    {
        $module = TrainingModule::create([
            'title' => 'Course without coursework settings',
            'category_id' => $this->category->id,
            'created_by' => $this->instructor->id,
            'status' => 'draft',
            'assignment_submission_required' => false,
            'peer_feedback_required' => false,
        ]);

        $this->actingAs($this->instructor)->get(route('coursework.index', $module))
            ->assertOk()->assertSee('Assignment settings are off for this course');

        $this->post(route('coursework.store', $module), [
            'title' => 'Not enabled yet',
            'due_at' => now()->addDays(3)->format('Y-m-d\\TH:i'),
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('course_assignments', ['training_module_id' => $module->id]);
    }

    public function test_required_course_assignments_must_pass_before_completion_request(): void
    {
        $assignment = CourseAssignment::create([
            'training_module_id' => $this->module->id,
            'created_by' => $this->instructor->id,
            'title' => 'Required design assignment',
            'due_at' => now()->addDay(),
        ]);

        $this->actingAs($this->learner)->post(route('modules.complete', $this->module))
            ->assertRedirect()
            ->assertSessionHas('error');

        AssignmentSubmission::create([
            'course_assignment_id' => $assignment->id,
            'learner_id' => $this->learner->id,
            'file_path' => 'assignment-submissions/test.pdf',
            'original_filename' => 'design.pdf',
            'file_size' => 100,
            'status' => 'passed',
            'result' => 'pass',
            'reviewed_by' => $this->instructor->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($this->learner)->post(route('modules.complete', $this->module))
            ->assertRedirect()
            ->assertSessionHas('status');
    }
}
