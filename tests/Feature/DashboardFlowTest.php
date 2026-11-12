<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\Department;
use App\Models\ModuleProgress;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * All four roles land on the same dashboard shell: greeting, four metric
 * cards, a trend chart with a gauge beside it, then detail cards. Only the
 * scope and the wording change.
 */
class DashboardFlowTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->category = Category::create(['name' => 'Safety']);
    }

    private function user(string $role, string $name, ?Department $department = null): User
    {
        $user = User::factory()->create(['name' => $name, 'department_id' => $department?->id]);
        $user->assignRole($role);

        return $user;
    }

    private function enrolledCourse(User $creator, User $learner, int $percentage = 40): TrainingModule
    {
        $module = TrainingModule::create([
            'title' => 'Working at Height',
            'category_id' => $this->category->id,
            'created_by' => $creator->id,
            'status' => 'published',
        ]);

        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'assigned_by' => $creator->id,
            'status' => 'in_progress',
        ]);

        ModuleProgress::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'percentage' => $percentage,
            'last_accessed_at' => now(),
        ]);

        return $module;
    }

    public function test_a_learner_gets_the_learner_dashboard(): void
    {
        $instructor = $this->user('instructor', 'Instruction One');
        $learner = $this->user('learner', 'Amina Learner');

        $this->enrolledCourse($instructor, $learner);

        $this->actingAs($learner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('My learning activity')
            ->assertSee('Overall progress')
            ->assertSee('My results')
            ->assertSee('Assigned courses')
            ->assertDontSee('Teaching activity')
            ->assertDontSee('Your courses');
    }

    public function test_an_instructor_manager_gets_the_teaching_dashboard(): void
    {
        $manager = $this->user('instructor_manager', 'Manager One');
        $learner = $this->user('learner', 'Bekele Learner');

        $this->enrolledCourse($manager, $learner);

        $this->actingAs($manager)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Teaching activity')
            ->assertSee('Your courses')
            ->assertDontSee('My learning activity');
    }

    public function test_an_instructor_gets_the_teaching_dashboard(): void
    {
        $instructor = $this->user('instructor', 'Instruction One');
        $learner = $this->user('learner', 'Bekele Learner');

        $this->enrolledCourse($instructor, $learner);

        $this->actingAs($instructor)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Teaching activity')
            ->assertSee('Completion target')
            ->assertDontSee('My results');
    }

    public function test_an_admin_gets_the_institute_dashboard(): void
    {
        $admin = $this->user('admin', 'Admin One');
        $instructor = $this->user('instructor', 'Instruction One');
        $learner = $this->user('learner', 'Amina Learner', Department::create(['name' => 'Operations']));

        $this->enrolledCourse($instructor, $learner);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Learning activity')
            ->assertSee('Learners by department')
            ->assertDontSee('My learning activity')
            ->assertDontSee('Teaching activity');
    }
}