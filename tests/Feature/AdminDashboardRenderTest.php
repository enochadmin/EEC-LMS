<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\Department;
use App\Models\EnrollmentRequest;
use App\Models\ModuleProgress;
use App\Models\TrainingModule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_with_live_data(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $department = Department::create(['name' => 'Operations']);

        $admin = User::factory()->create(['name' => 'Henok Admin']);
        $admin->assignRole('admin');

        $learner = User::factory()->create(['name' => 'Amina Learner', 'department_id' => $department->id]);
        $learner->assignRole('learner');

        $category = Category::create(['name' => 'Safety']);

        $module = TrainingModule::create([
            'title' => 'Fire Safety Basics',
            'category_id' => $category->id,
            'created_by' => $admin->id,
            'status' => 'published',
        ]);

        AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'assigned_by' => $admin->id,
            'status' => 'in_progress',
        ]);

        ModuleProgress::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'completed_lessons' => 2,
            'total_lessons' => 4,
            'percentage' => 50,
            'last_accessed_at' => now(),
        ]);

        EnrollmentRequest::create([
            'user_id' => $learner->id,
            'training_module_id' => $module->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Amina Learner');
        $response->assertSee('Fire Safety Basics');
        $response->assertSee('Operations');
        $response->assertSee('Completion target');
    }

    public function test_learner_still_gets_the_learner_dashboard(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $learner = User::factory()->create(['name' => 'Bekele Learner']);
        $learner->assignRole('learner');

        $this->actingAs($learner)->get('/dashboard')->assertOk();
    }
}