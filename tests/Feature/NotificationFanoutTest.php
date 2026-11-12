<?php

namespace Tests\Feature;

use App\Models\AssignedModule;
use App\Models\Certificate;
use App\Models\Category;
use App\Models\EnrollmentRequest;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\ModuleCompletionApproval;
use App\Models\TrainingModule;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class NotificationFanoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_workflow_events_notify_learner_assigner_creator_and_admin_by_database_and_mail(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $creator = User::factory()->create();
        $creator->assignRole('instructor');
        $assigner = User::factory()->create();
        $assigner->assignRole('instructor');
        $learner = User::factory()->create();
        $learner->assignRole('learner');
        $seededAdmin = User::where('email', 'admin@example.com')->firstOrFail();

        $module = TrainingModule::create([
            'title' => 'Notification course',
            'category_id' => Category::create(['name' => 'Notifications'])->id,
            'created_by' => $creator->id,
            'status' => 'published',
        ]);
        $assignedModule = AssignedModule::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'assigned_by' => $assigner->id,
            'status' => 'in_progress',
        ]);
        $service = app(NotificationService::class);
        $mailChannels = [];
        Event::listen(NotificationSent::class, function (NotificationSent $event) use (&$mailChannels) {
            if ($event->channel === 'mail') {
                $mailChannels[] = $event->notifiable->id;
            }
        });

        $service->enrollmentRequested($module, $learner);
        $service->enrollmentDecided($module, $learner, true, $assignedModule);

        $lesson = Lesson::create([
            'training_module_id' => $module->id,
            'title' => 'Lesson one',
            'content' => 'Read and submit.',
            'order' => 1,
        ]);
        $lessonCompletion = LessonCompletion::create([
            'user_id' => $learner->id,
            'training_module_id' => $module->id,
            'lesson_id' => $lesson->id,
            'status' => 'pending',
        ]);
        $service->lessonSubmitted($lessonCompletion);
        $lessonCompletion->update(['status' => 'approved']);
        $service->lessonDecided($lessonCompletion);

        $moduleApproval = ModuleCompletionApproval::create([
            'training_module_id' => $module->id,
            'user_id' => $learner->id,
            'status' => 'pending',
        ]);
        $service->moduleSubmitted($moduleApproval);
        $moduleApproval->update(['status' => 'approved']);
        $service->moduleDecided($moduleApproval);

        $certificate = Certificate::create([
            'user_id' => $learner->id,
            'issued_by' => $creator->id,
            'training_module_id' => $module->id,
            'certificate_number' => 'EEC-2026-9999',
            'file_path' => 'certificates/test.pdf',
            'issued_at' => now(),
        ]);
        $service->certificateIssued($certificate);
        $service->certificateRevoked($certificate);

        $this->assertSame(8, $learner->notifications()->count());
        $this->assertSame(7, $assigner->notifications()->count());
        $this->assertSame(8, $creator->notifications()->count());
        $this->assertSame(8, $admin->notifications()->count());
        $this->assertSame(8, $seededAdmin->notifications()->count());

        $this->assertCount(39, $mailChannels, 'Every event recipient should receive a mail-channel notification.');
    }

    public function test_unread_endpoint_returns_payload_for_bell_polling(): void
    {
        $user = User::factory()->create();
        $user->notify(new \App\Notifications\WorkflowNotification('lesson_submitted', 'A lesson needs review.'));

        $this->actingAs($user)->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('notifications.0.message', 'A lesson needs review.')
            ->assertJsonPath('notifications.0.open_url', route('notifications.open', $user->unreadNotifications()->first()->id));
    }
}
