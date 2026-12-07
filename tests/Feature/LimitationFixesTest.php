<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\CourseAssignment;
use App\Models\Department;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use ZipArchive;

class LimitationFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['manage users', 'manage modules', 'assign modules', 'issue certificates', 'view certificates'] as $perm) {
            Permission::findOrCreate($perm);
        }

        Role::findOrCreate('admin')->givePermissionTo(Permission::all());
        Role::findOrCreate('instructor')->givePermissionTo(['manage modules', 'assign modules', 'issue certificates', 'view certificates']);
        Role::findOrCreate('learner')->givePermissionTo(['view certificates']);
    }

    public function test_admin_can_download_xlsx_template_with_dropdowns_and_import_users_with_passwords(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Department::create(['name' => 'Engineering']);

        $templateResponse = $this->actingAs($admin)->get(route('users.template'));
        $templateResponse->assertOk();

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
        file_put_contents($tmpXlsx, $templateResponse->getFile()->getContent());

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmpXlsx) === true);
        $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet2 = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        @unlink($tmpXlsx);

        $this->assertStringContainsString('dataValidation', $sheet1);
        $this->assertStringContainsString('password', $sheet1);
        $this->assertStringContainsString('Engineering', $sheet2);

        // Import CSV with password, valid role, optional blank department, and one invalid role
        $csv = implode("\n", [
            'employee_id,first_name,last_name,email,password,role,department',
            'EMP100,Abebe,Bikila,abebe@eec.test,Secret1234,learner,',
            'EMP101,Bad,Role,bad@eec.test,Secret1234,nonexistent_role,Engineering',
        ]);

        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $this->actingAs($admin)
            ->post(route('users.import'), ['file' => $file])
            ->assertRedirect();

        $created = User::where('email', 'abebe@eec.test')->first();
        $this->assertNotNull($created);
        $this->assertTrue(Hash::check('Secret1234', $created->password));
        $this->assertTrue($created->hasRole('learner'));
        $this->assertNull($created->department_id);

        // Invalid role row must not create a roleless user
        $this->assertNull(User::where('email', 'bad@eec.test')->first());
    }

    public function test_peer_review_is_mandatory_when_ticked_on_course_and_override_prevents_deadlock(): void
    {
        Storage::fake('local');

        $instructor = User::factory()->create();
        $instructor->assignRole('instructor');
        $learner = User::factory()->create();
        $learner->assignRole('learner');
        $peer = User::factory()->create();
        $peer->assignRole('learner');

        $category = Category::create(['name' => 'Engineering']);

        $module = TrainingModule::create([
            'title' => 'Structural Safety',
            'slug' => 'structural-safety',
            'category_id' => $category->id,
            'status' => 'published',
            'course_type' => 'sequential',
            'assignment_submission_required' => true,
            'peer_feedback_required' => true,
            'created_by' => $instructor->id,
        ]);

        AssignedModule::create(['user_id' => $learner->id, 'training_module_id' => $module->id, 'assigned_by' => $instructor->id, 'status' => 'in_progress']);
        AssignedModule::create(['user_id' => $peer->id, 'training_module_id' => $module->id, 'assigned_by' => $instructor->id, 'status' => 'in_progress']);

        // Even if peer_review_enabled is omitted, course setting makes it mandatory
        $this->actingAs($instructor)
            ->post(route('coursework.store', $module), [
                'title' => 'Design Review',
                'due_at' => now()->addDays(5)->toDateTimeString(),
            ])
            ->assertRedirect();

        $assignment = CourseAssignment::firstOrFail();
        $this->assertTrue($assignment->peer_review_enabled);
        $this->assertSame(1, $assignment->peer_reviews_required);

        // Learner submits work -> peer review assigned
        $this->actingAs($learner)
            ->post(route('coursework.submit', $assignment), [
                'file' => UploadedFile::fake()->create('work.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $submission = $assignment->submissions()->firstOrFail();
        $this->assertSame('peer_review', $submission->status);

        // Normal grading still blocked while peer review is pending
        $this->actingAs($instructor)
            ->patch(route('submissions.grade', $submission), ['result' => 'pass'])
            ->assertStatus(422);

        // Override resolves deadlock cleanly
        $this->actingAs($instructor)
            ->patch(route('submissions.grade', $submission), [
                'result' => 'pass',
                'override_peer_review' => '1',
                'instructor_feedback' => 'Graded via override.',
            ])
            ->assertRedirect();

        $this->assertSame('passed', $submission->fresh()->status);
        $this->assertSame('rejected', $submission->peerReviews()->first()->status);
    }

    public function test_revoking_certificate_soft_revokes_and_shows_revoked_status_on_verify(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $learner = User::factory()->create();
        $learner->assignRole('learner');
        $category = Category::create(['name' => 'Compliance']);

        $module = TrainingModule::create([
            'title' => 'Compliance 101',
            'slug' => 'compliance-101',
            'category_id' => $category->id,
            'status' => 'published',
            'course_type' => 'free',
            'created_by' => $admin->id,
        ]);

        Storage::disk('public')->put('certificates/EEC-2026-0001.pdf', 'pdf-bytes');

        $certificate = Certificate::create([
            'user_id' => $learner->id,
            'issued_by' => $admin->id,
            'training_module_id' => $module->id,
            'certificate_number' => 'EEC-2026-0001',
            'file_path' => 'certificates/EEC-2026-0001.pdf',
            'issued_at' => now(),
            'cycle_number' => 1,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.certificates.destroy', $certificate), ['reason' => 'Issued in error'])
            ->assertRedirect();

        $certificate->refresh();
        $this->assertNotNull($certificate->revoked_at);
        $this->assertSame($admin->id, $certificate->revoked_by);
        $this->assertSame('Issued in error', $certificate->revocation_reason);

        $this->get('/verify/EEC-2026-0001')
            ->assertOk()
            ->assertSee('Certificate revoked')
            ->assertSee('Issued in error');

        $this->actingAs($learner)
            ->get(route('certificates.download', $certificate))
            ->assertStatus(410);
    }
}
