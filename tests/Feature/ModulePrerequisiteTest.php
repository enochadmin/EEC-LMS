<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\EnrollmentRequest;
use App\Models\ModuleCompletionApproval;
use App\Models\TrainingModule;
use App\Models\User;
use App\Services\PrerequisiteService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Course prerequisites: a course that builds on another can only be enrolled
 * once the learner's history shows the earlier course completed.
 */
class ModulePrerequisiteTest extends TestCase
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

        $this->learner = User::factory()->create(['name' => 'Learner One']);
        $this->learner->assignRole('learner');

        $this->instructor = User::factory()->create(['name' => 'Instructor One']);
        $this->instructor->assignRole('instructor');
    }

    private function module(string $title, string $status = 'published'): TrainingModule
    {
        return TrainingModule::create([
            'title' => $title,
            'category_id' => $this->category->id,
            'description' => $title . ' description',
            'duration_minutes' => 30,
            'created_by' => $this->instructor->id,
            'status' => $status,
        ]);
    }

    private function complete(TrainingModule $module, User $learner): void
    {
        ModuleCompletionApproval::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'status' => 'approved',
            'approved_by' => $this->instructor->id,
            'approved_at' => now(),
        ]);

        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'assigned_by' => $this->instructor->id,
            'status' => 'completed',
        ]);
    }

    public function test_enrollment_is_blocked_until_the_prerequisite_is_completed(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        $this->actingAs($this->learner)
            ->post(route('modules.enroll', $advanced))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('enrollment_requests', 0);

        // Completing the prerequisite is what unlocks the next course.
        $this->complete($basics, $this->learner);

        $this->actingAs($this->learner)
            ->post(route('modules.enroll', $advanced))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('enrollment_requests', [
            'training_module_id' => $advanced->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);
    }

    public function test_approval_rechecks_the_prerequisite_and_declines_the_request(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        // A request that predates the rule (or a corrected history) must not
        // slip through when the instructor approves it.
        $request = EnrollmentRequest::create([
            'training_module_id' => $advanced->id,
            'user_id' => $this->learner->id,
            'status' => 'pending',
        ]);

        $this->actingAs($this->instructor)
            ->patch(route('enrollment-approvals.approve', $request))
            ->assertSessionHas('error');

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertDatabaseMissing('assigned_modules', [
            'training_module_id' => $advanced->id,
            'user_id' => $this->learner->id,
        ]);
    }

    public function test_instructor_must_override_prerequisites_to_assign(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        $this->actingAs($this->instructor)
            ->post(route('modules.assign', $advanced), ['user_id' => $this->learner->id])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('assigned_modules', [
            'training_module_id' => $advanced->id,
            'user_id' => $this->learner->id,
        ]);

        $this->actingAs($this->instructor)
            ->post(route('modules.assign', $advanced), [
                'user_id' => $this->learner->id,
                'override_prerequisites' => 1,
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('assigned_modules', [
            'training_module_id' => $advanced->id,
            'user_id' => $this->learner->id,
        ]);
    }

    public function test_a_prerequisite_chain_cannot_loop_back_on_itself(): void
    {
        $first = $this->module('Course A');
        $second = $this->module('Course B');

        $second->prerequisites()->attach($first->id);

        // Course A cannot then require Course B: nothing could ever start.
        $this->actingAs($this->instructor)
            ->put(route('modules.update', $first), [
                'title' => $first->title,
                'category_id' => $this->category->id,
                'status' => 'published',
                'course_type' => 'free',
                'prerequisites' => [$second->id],
            ])
            ->assertSessionHas('error');

        $this->assertCount(0, $first->fresh()->prerequisites);
    }

    public function test_picker_excludes_courses_that_depend_on_this_one(): void
    {
        $first = $this->module('Course A');
        $second = $this->module('Course B');
        $second->prerequisites()->attach($first->id);

        $options = app(PrerequisiteService::class)->selectableModules($first)->pluck('id');

        $this->assertFalse($options->contains($second->id));
    }

    public function test_store_persists_the_chosen_prerequisites(): void
    {
        $basics = $this->module('Fire Safety Basics');

        $this->actingAs($this->instructor)
            ->post(route('modules.store'), [
                'title' => 'Fire Warden',
                'category_id' => $this->category->id,
                'status' => 'published',
                'course_type' => 'free',
                'prerequisites' => [$basics->id],
            ])
            ->assertRedirect();

        $created = TrainingModule::where('title', 'Fire Warden')->firstOrFail();

        $this->assertSame([$basics->id], $created->prerequisites()->pluck('training_modules.id')->all());
    }

    public function test_discover_marks_a_locked_course_and_explains_why(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $advanced = $this->module('Fire Warden');
        $advanced->prerequisites()->attach($basics->id);

        $response = $this->actingAs($this->learner)->get(route('discover.index'))->assertOk();

        $state = $response->viewData('prerequisiteState');

        $this->assertTrue($state[$advanced->id]['locked']);
        $this->assertFalse($state[$basics->id]['locked']);
        $response->assertSee('Enrollment locked');
        $response->assertSee('Fire Safety Basics');
    }

    public function test_completed_courses_are_listed_in_learner_history_and_profile(): void
    {
        $basics = $this->module('Fire Safety Basics');
        $this->complete($basics, $this->learner);

        $this->actingAs($this->learner)
            ->get(route('profile.history'))
            ->assertOk()
            ->assertSee('Learning history')
            ->assertSee('Fire Safety Basics');

        $this->actingAs($this->learner)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Learning history')
            ->assertSee('Fire Safety Basics');
    }
}
