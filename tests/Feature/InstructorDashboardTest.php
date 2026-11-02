<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\ModuleCompletionApproval;
use App\Models\ModuleProgress;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The instructor dashboard: courses they created or were assigned to manage,
 * who is performing best, which course needs attention, what to do next — and
 * certificates they issued only, never the institute-wide totals.
 */
class InstructorDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private User $otherInstructor;

    private User $learnerA;

    private User $learnerB;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->category = Category::create(['name' => 'Safety']);

        $this->instructor = User::factory()->create(['name' => 'Instructor One']);
        $this->instructor->assignRole('instructor');

        $this->otherInstructor = User::factory()->create(['name' => 'Instructor Two']);
        $this->otherInstructor->assignRole('instructor');

        $this->learnerA = User::factory()->create(['name' => 'Amina Learner']);
        $this->learnerA->assignRole('learner');

        $this->learnerB = User::factory()->create(['name' => 'Bekele Learner']);
        $this->learnerB->assignRole('learner');
    }

    private function module(string $title, User $creator, string $status = 'published'): TrainingModule
    {
        return TrainingModule::create([
            'title' => $title,
            'category_id' => $this->category->id,
            'description' => $title . ' description',
            'duration_minutes' => 30,
            'created_by' => $creator->id,
            'status' => $status,
        ]);
    }

    private function enroll(TrainingModule $module, User $learner, float $percentage, ?User $assigner = null): void
    {
        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'assigned_by' => ($assigner ?? $this->instructor)->id,
            'status' => $percentage >= 100 ? 'completed' : 'in_progress',
        ]);

        ModuleProgress::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'completed_lessons' => $percentage >= 100 ? 2 : 0,
            'total_lessons' => 2,
            'completed_quizzes' => 0,
            'total_quizzes' => 0,
            'percentage' => $percentage,
        ]);
    }

    private function certificate(TrainingModule $module, User $learner, User $issuer): Certificate
    {
        return Certificate::create([
            'user_id' => $learner->id,
            'issued_by' => $issuer->id,
            'training_module_id' => $module->id,
            'certificate_number' => 'EEC-2026-' . str_pad((string) (Certificate::count() + 1), 4, '0', STR_PAD_LEFT),
            'file_path' => 'certificates/test.pdf',
            'issued_at' => now(),
        ]);
    }

    public function test_instructor_only_sees_the_certificates_they_issued(): void
    {
        $module = $this->module('Fire Safety', $this->instructor);

        $mine = $this->certificate($module, $this->learnerA, $this->instructor);
        $theirs = $this->certificate($module, $this->learnerB, $this->otherInstructor);

        $response = $this->actingAs($this->instructor)->get(route('dashboard'))->assertOk();

        $insights = $response->viewData('instructorInsights');

        $this->assertSame(1, $insights['certificates_issued']);

        $response->assertSee('Certificate Issued')
            ->assertSee('issued by you')
            // Certificate activity now lives on Reports, scoped to this instructor.
            ->assertDontSee($mine->certificate_number)
            ->assertDontSee($theirs->certificate_number)
            ->assertDontSee('users certified');

        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee($mine->certificate_number)
            ->assertDontSee($theirs->certificate_number);
    }

    public function test_instructor_sees_courses_they_created_advise_or_manage(): void
    {
        $created = $this->module('Course I Created', $this->instructor);
        $advised = $this->module('Course I Advise', $this->otherInstructor);
        $advised->advisors()->attach($this->instructor->id, ['assigned_by' => $this->otherInstructor->id]);

        // Not mine at all: neither created, advised, nor anyone I enrolled.
        $this->module('Someone Elses Course', $this->otherInstructor);

        // A course I do not own, but I enrolled a learner into it.
        $managed = $this->module('Course I Assigned', $this->otherInstructor);
        $this->enroll($managed, $this->learnerA, 100, $this->instructor);

        $this->enroll($created, $this->learnerA, 100);
        $this->enroll($created, $this->learnerB, 20);

        $response = $this->actingAs($this->instructor)->get(route('dashboard'))->assertOk();
        $insights = $response->viewData('instructorInsights');

        $titles = $insights['courses']->map(fn (array $course) => $course['module']->title)->all();

        sort($titles);
        $this->assertSame(['Course I Advise', 'Course I Assigned', 'Course I Created'], $titles);

        // 3 courses, 3 enrolments (one learner is enrolled twice).
        $this->assertSame(3, $insights['totals']['courses']);
        $this->assertSame(3, $insights['totals']['learners']);

        // Half the learners finished "Course I Created" → it is doing well.
        $createdStats = $insights['courses']->firstWhere('module.id', $created->id);
        $this->assertSame(2, $createdStats['learners']);
        $this->assertSame(1, $createdStats['completed']);
        $this->assertSame(50.0, $createdStats['completion_rate']);
        $this->assertSame('steady', $createdStats['health']);

        $response->assertSee('Your courses')
            ->assertSee('Course I Created')
            ->assertSee('Course I Advise')
            ->assertDontSee('Someone Elses Course');
    }

    public function test_top_performer_is_the_learner_furthest_through_the_instructors_courses(): void
    {
        $module = $this->module('Fire Safety', $this->instructor);

        $this->enroll($module, $this->learnerA, 100);
        $this->enroll($module, $this->learnerB, 35);

        $response = $this->actingAs($this->instructor)->get(route('dashboard'))->assertOk();

        $top = $response->viewData('instructorInsights')['top_performer'];

        $this->assertNotNull($top);
        $this->assertSame('Amina Learner', $top['user']->name);
        $this->assertSame(100.0, $top['avg_progress']);
        $this->assertSame($module->id, $top['module']->id);

        $response->assertSee('Top performer')->assertSee('Amina Learner');
    }

    public function test_a_course_with_a_waiting_review_needs_attention_and_is_recommended(): void
    {
        $module = $this->module('Fire Safety', $this->instructor);
        $this->enroll($module, $this->learnerA, 100);

        ModuleCompletionApproval::create([
            'training_module_id' => $module->id,
            'user_id' => $this->learnerA->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->instructor)->get(route('dashboard'))->assertOk();
        $insights = $response->viewData('instructorInsights');

        $course = $insights['courses']->firstWhere('module.id', $module->id);

        $this->assertSame('attention', $course['health']);
        $this->assertSame(1, $course['pending_completions']);
        $this->assertStringContainsString('waiting for your review', $course['reason']);

        $this->assertSame(1, $insights['totals']['pending_reviews']);
        $this->assertCount(1, $insights['attention']);

        $tip = collect($insights['recommendations'])->firstWhere('tone', 'action');
        $this->assertNotNull($tip);
        $this->assertStringContainsString('completion request', $tip['text']);
        $this->assertSame(route('module-approvals.index'), $tip['url']);

        $response->assertSee('Needs attention')
            ->assertSee('Recommended next steps')
            ->assertSee('Fire Safety');
    }

    public function test_instructor_dashboard_paginates_overview_lists_and_hides_the_reports_sections(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $course = $this->module('Managed course ' . $i, $this->instructor, $i <= 5 ? 'draft' : 'published');
            if ($i <= 5) {
                $this->enroll($course, $this->learnerA, 10);
            }
        }

        $response = $this->actingAs($this->instructor)->get(route('dashboard', [
            'courses_page' => 2,
            'attention_page' => 2,
            'recommendations_page' => 2,
        ]))->assertOk();

        $insights = $response->viewData('instructorInsights');
        $this->assertSame(8, $insights['courses_paginated']->total());
        $this->assertCount(4, $insights['courses_paginated']);
        $this->assertSame(5, $insights['attention_paginated']->total());
        $this->assertCount(2, $insights['attention_paginated']);
        $this->assertSame(6, $insights['recommendations_paginated']->total());
        $this->assertCount(3, $insights['recommendations_paginated']);

        $response->assertSee('Your courses')
            ->assertDontSee('Recent Assignments')
            ->assertDontSee('Users Per Module');
    }

    public function test_recent_assignment_activity_is_available_on_the_reports_page(): void
    {
        $module = $this->module('Report course', $this->instructor);
        $this->enroll($module, $this->learnerA, 25);
        $certificate = $this->certificate($module, $this->learnerA, $this->instructor);

        $this->actingAs($this->instructor)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Recent activity')
            ->assertSee('Recent assignments')
            ->assertSee('Amina Learner')
            ->assertSee('Recent certificates')
            ->assertSee($certificate->certificate_number);
    }

    public function test_an_admin_still_sees_the_institute_wide_certificate_numbers(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $module = $this->module('Fire Safety', $this->instructor);
        $this->certificate($module, $this->learnerA, $this->instructor);

        $response = $this->actingAs($admin)->get(route('dashboard'))->assertOk();

        $this->assertNull($response->viewData('instructorInsights'));

        $response->assertSee('users certified')
            ->assertDontSee('issued by you')
            ->assertDontSee('Your courses');
    }

    public function test_a_learner_never_sees_the_instructor_panels(): void
    {
        $response = $this->actingAs($this->learnerA)->get(route('dashboard'))->assertOk();

        $this->assertNull($response->viewData('instructorInsights'));

        $response->assertDontSee('Your courses')
            ->assertDontSee('Top performer')
            ->assertDontSee('Certificate Issued');
    }
}

