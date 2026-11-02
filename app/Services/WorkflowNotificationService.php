<?php

namespace App\Services;

use App\Models\AssignedModule;
use App\Models\TrainingModule;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Illuminate\Database\QueryException;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;

/**
 * Central notification sender and staff-recipient resolver for LMS workflows.
 * Scheduled events may supply a stable key so retries never duplicate notices.
 */
class WorkflowNotificationService
{
    public function send(
        User $recipient,
        Notification $notification,
        ?string $eventKey = null,
    ): bool {
        if ($eventKey === null) {
            $recipient->notify($notification);

            return true;
        }

        try {
            return DB::transaction(function () use ($recipient, $notification, $eventKey) {
                $inserted = DB::table('workflow_notification_deliveries')->insertOrIgnore([
                    'user_id' => $recipient->id,
                    'event_key' => $eventKey,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($inserted === 0) {
                    return false;
                }

                $recipient->notify($notification);

                return true;
            });
        } catch (QueryException $exception) {
            // A concurrent scheduler process may have inserted the same key.
            if (DB::table('workflow_notification_deliveries')
                ->where('user_id', $recipient->id)
                ->where('event_key', $eventKey)
                ->exists()) {
                return false;
            }

            throw $exception;
        }
    }

    public function notify(
        User $recipient,
        string $type,
        string $message,
        ?string $url = null,
        array $meta = [],
        ?string $eventKey = null,
    ): bool {
        return $this->send(
            $recipient,
            new WorkflowNotification($type, $message, $url, $meta),
            $eventKey,
        );
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    public function courseInstructors(AssignedModule $assignment)
    {
        $assignment->loadMissing(['assigner', 'module.creator', 'module.advisors']);

        return collect([$assignment->assigner])
            ->merge($assignment->module ? $this->moduleInstructors($assignment->module) : collect())
            ->filter(fn ($user) => $user instanceof User && $user->hasAnyRole(['instructor', 'instructor_manager']))
            ->unique('id')
            ->values();
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    public function moduleInstructors(TrainingModule $module)
    {
        $module->loadMissing(['creator', 'advisors']);

        return collect([
            $module->creator,
            ...$module->advisors->all(),
        ])
            ->filter(fn ($user) => $user instanceof User && $user->hasAnyRole(['instructor', 'instructor_manager']))
            ->unique('id')
            ->values();
    }

    public function primaryModuleReviewer(TrainingModule $module): ?User
    {
        $module->loadMissing(['creator', 'advisors']);
        $candidates = collect([$module->creator, ...$module->advisors->all()])
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id');

        return $candidates->first(fn (User $user) => $user->hasAnyRole(['instructor', 'instructor_manager']))
            ?? $candidates->first(fn (User $user) => $user->hasRole('admin'));
    }

    public function primaryCourseReviewer(AssignedModule $assignment): ?User
    {
        $assignment->loadMissing(['assigner', 'module.creator', 'module.advisors']);
        $candidates = collect([$assignment->assigner])
            ->merge($assignment->module ? collect([$this->primaryModuleReviewer($assignment->module)]) : collect())
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id');

        return $candidates->first(fn (User $user) => $user->hasAnyRole(['instructor', 'instructor_manager']))
            ?? $candidates->first(fn (User $user) => $user->hasRole('admin'));
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    public function learnerManagers(User $learner, ?AssignedModule $assignment = null)
    {
        $learner->loadMissing('manager', 'department.head');

        return collect([
            $learner->manager,
            $learner->department?->head,
            $assignment?->module?->department?->head,
        ])
            ->filter(fn ($user) => $user instanceof User && $user->id !== $learner->id)
            ->unique('id')
            ->values();
    }

    /** @return \Illuminate\Support\Collection<int, User> */
    public function admins()
    {
        return User::role('admin')->get()->unique('id')->values();
    }
}
