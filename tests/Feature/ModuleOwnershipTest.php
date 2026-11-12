<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private User $owner;
    private User $otherInstructor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->category = Category::create(['name' => 'Ownership tests']);
        $this->owner = User::factory()->create();
        $this->owner->assignRole('instructor');
        $this->otherInstructor = User::factory()->create();
        $this->otherInstructor->assignRole('instructor');
    }

    private function module(User $creator, string $title): TrainingModule
    {
        return TrainingModule::create([
            'title' => $title,
            'category_id' => $this->category->id,
            'created_by' => $creator->id,
            'status' => 'draft',
        ]);
    }

    public function test_instructor_can_manage_own_module_but_not_another_instructors_module(): void
    {
        $own = $this->module($this->owner, 'My course');
        $other = $this->module($this->otherInstructor, 'Another instructor course');

        $this->actingAs($this->owner)->get(route('modules.edit', $own))->assertOk();
        $this->get(route('modules.edit', $other))->assertForbidden();

        $this->put(route('modules.update', $other), [
            'title' => 'Unauthorized edit',
            'category_id' => $this->category->id,
            'status' => 'draft',
            'course_type' => 'free',
        ])->assertForbidden();
        $this->delete(route('modules.destroy', $other))->assertForbidden();
        $this->post(route('modules.publish', $other))->assertForbidden();

        $this->put(route('modules.update', $own), [
            'title' => 'My updated course',
            'category_id' => $this->category->id,
            'status' => 'draft',
            'course_type' => 'free',
        ])->assertRedirect(route('modules.show', $own));

        $this->assertDatabaseHas('training_modules', [
            'id' => $own->id,
            'title' => 'My updated course',
        ]);
        $this->assertDatabaseHas('training_modules', [
            'id' => $other->id,
            'title' => 'Another instructor course',
        ]);
    }

    public function test_instructor_listing_separates_owned_and_available_courses_and_only_shows_owner_edit_link(): void
    {
        $own = $this->module($this->owner, 'Owned course');
        $other = $this->module($this->otherInstructor, 'Available course');

        $response = $this->actingAs($this->owner)->get(route('modules.index'))->assertOk()
            ->assertSee('Modules created by you')
            ->assertSee('Available modules')
            ->assertSee('Owned course')
            ->assertSee('Available course');

        $html = $response->getContent();
        $this->assertStringContainsString(route('modules.edit', $own), $html);
        $this->assertStringNotContainsString(route('modules.edit', $other), $html);

        $this->get(route('modules.show', $own))->assertOk()->assertSee('Edit');
        $this->get(route('modules.show', $other))->assertOk()->assertDontSee('Edit');
    }

    public function test_only_admins_keep_cross_course_management_access(): void
    {
        $other = $this->module($this->otherInstructor, 'Managed course');

        $manager = User::factory()->create();
        $manager->assignRole('instructor_manager');
        $this->actingAs($manager)->get(route('modules.edit', $other))->assertForbidden();

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->actingAs($admin)->get(route('modules.edit', $other))->assertOk();
    }

    public function test_non_owner_cannot_see_lesson_or_assignment_management_and_lesson_endpoints_are_forbidden(): void
    {
        $other = $this->module($this->otherInstructor, 'Another instructor course');

        $response = $this->actingAs($this->owner)->get(route('modules.show', $other))->assertOk();
        $response->assertDontSee('Add Lesson');
        $response->assertDontSee('Manage Module Assignment');
        $response->assertDontSee('Manage course assignments');

        $this->get(route('lessons.create', ['module_id' => $other->id]))->assertForbidden();
        $this->post(route('lessons.store'), [
            'training_module_id' => $other->id,
            'title' => 'Unauthorized lesson',
            'content' => 'Should not be added',
        ])->assertForbidden();
        $this->get(route('coursework.index', $other))->assertForbidden();
        $this->post(route('coursework.store', $other), [
            'title' => 'Unauthorized assignment',
            'due_at' => now()->addDays(5)->toDateTimeString(),
        ])->assertForbidden();
    }

    public function test_instructor_can_assign_learners_only_to_their_own_courses(): void
    {
        $own = $this->module($this->owner, 'My assignable course');
        $other = $this->module($this->otherInstructor, 'Not my course');
        $learner = User::factory()->create();
        $learner->assignRole('learner');

        $this->actingAs($this->owner)->get(route('modules.assign.index', $own))->assertOk();
        $this->get(route('modules.assign.index', $other))->assertForbidden();
        $this->post(route('modules.assign', $other), ['user_ids' => [$learner->id]])->assertForbidden();
        $this->assertDatabaseMissing('assigned_modules', [
            'training_module_id' => $other->id,
            'user_id' => $learner->id,
        ]);

        $this->post(route('modules.assign', $own), ['user_ids' => [$learner->id]])
            ->assertRedirect(route('modules.assign.index', $own));
        $this->assertDatabaseHas('assigned_modules', [
            'training_module_id' => $own->id,
            'user_id' => $learner->id,
            'assigned_by' => $this->owner->id,
        ]);
    }
}
