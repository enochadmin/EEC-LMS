<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ModuleCompletionApproval;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The prerequisite field and lock state must render on every screen that
 * creates, edits or opens a course.
 */
class PrerequisiteUiTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    private User $instructor;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->category = Category::create(['name' => 'Fire Safety']);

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

    public function test_create_and_edit_forms_offer_the_prerequisite_picker(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        $this->actingAs($this->instructor)
            ->get(route('modules.create.manual'))
            ->assertOk()
            ->assertSee('Prerequisite courses')
            ->assertSee('Search courses by name')
            ->assertSee('Search instructors by name')
            ->assertSee('Fire Safety Basics');

        $this->actingAs($this->instructor)
            ->get(route('modules.edit', $advanced))
            ->assertOk()
            ->assertSee('Prerequisite courses')
            ->assertSee('Search courses by name')
            ->assertSee('Search instructors by name')
            // The course itself is never offered as its own prerequisite.
            ->assertDontSee('<option value="' . $advanced->id . '" selected', false);
    }

    public function test_template_wizard_offers_the_prerequisite_picker(): void
    {
        $this->module('Fire Safety Basics');

        $this->actingAs($this->instructor)
            ->get(route('modules.create.template'))
            ->assertOk()
            ->assertSee('Prerequisite courses')
            ->assertSee('Fire Safety Basics');
    }

    public function test_course_page_shows_prerequisites_and_locks_enrollment(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        $this->actingAs($this->learner)
            ->get(route('modules.show', $advanced))
            ->assertOk()
            ->assertSee('Prerequisites')
            ->assertSee('Fire Safety Basics')
            ->assertSee('Enrollment locked')
            ->assertDontSee('Enroll Now');

        // After the prerequisite is approved the course opens.
        ModuleCompletionApproval::create([
            'training_module_id' => $basics->id,
            'user_id' => $this->learner->id,
            'status' => 'approved',
            'approved_by' => $this->instructor->id,
            'approved_at' => now(),
        ]);

        $this->actingAs($this->learner)
            ->get(route('modules.show', $advanced))
            ->assertOk()
            ->assertSee('Enroll Now')
            ->assertDontSee('Enrollment locked');
    }

    public function test_assignment_page_shows_the_override_checkbox(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        $this->actingAs($this->instructor)
            ->get(route('modules.assign.index', $advanced))
            ->assertOk()
            ->assertSee('Override prerequisites');
    }

    public function test_instructor_course_page_links_to_assignment_management_without_inline_assignment_form(): void
    {
        $module = $this->module('Fire Safety Basics');

        $this->actingAs($this->instructor)
            ->get(route('modules.show', $module))
            ->assertOk()
            ->assertSee('Manage Module Assignment')
            ->assertDontSee('Select user')
            ->assertDontSee('name="user_id"', false);
    }

    public function test_approval_queue_flags_a_missing_prerequisite(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        \App\Models\EnrollmentRequest::create([
            'training_module_id' => $advanced->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->instructor)
            ->get(route('enrollment-approvals.index'))
            ->assertOk()
            ->assertSee('Prerequisite missing')
            ->assertSee('Fire Safety Basics');
    }
}
