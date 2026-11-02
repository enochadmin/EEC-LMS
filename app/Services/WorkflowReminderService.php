<?php

namespace App\Services;

use App\Models\AssignedModule;
use App\Models\Certificate;
use App\Models\CertificateRenewal;
use App\Models\LessonCompletion;
use App\Models\ModuleCompletionApproval;
use App\Models\ModuleProgress;
use App\Models\QuizAttempt;
use App\Models\RetakeRequest;
use App\Models\User;
use App\Models\UserAnswer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class WorkflowReminderService
{
    public function __construct(private WorkflowNotificationService $notifications)
    {
    }

    public function sendTrainingReminders(): int
    {
        $sent = 0;
        $today = CarbonImmutable::today();

        AssignedModule::with(['user.manager', 'user.department.head', 'module.creator', 'module.advisors', 'module.department.head', 'assigner'])
            ->whereNotNull('due_date')
            ->where('status', '!=', 'completed')
            ->whereDate('due_date', '<=', $today->addDays(7)->toDateString())
            ->orderBy('id')
            ->chunkById(200, function ($assignments) use (&$sent, $today) {
                foreach ($assignments as $assignment) {
                    $learner = $assignment->user;
                    $module = $assignment->module;

                    if (! $learner || ! $module || ! $learner->hasRole('learner') || $learner->hasRole('admin')) {
                        continue;
                    }

                    $dueDate = CarbonImmutable::parse($assignment->due_date)->startOfDay();
                    $dueKey = $dueDate->toDateString();

                    if ($dueDate->greaterThanOrEqualTo($today)) {
                        $daysUntilDue = (int) $today->diffInDays($dueDate);

                        if (in_array($daysUntilDue, [7, 1, 0], true)) {
                            $label = match ($daysUntilDue) {
                                7 => 'in 7 days',
                                1 => 'tomorrow',
                                default => 'today',
                            };

                            $sent += (int) $this->notifications->notify(
                                $learner,
                                'course_due_reminder',
                                "Your course '{$module->title}' is due {$label} ({$dueKey}).",
                                route('modules.show', $module),
                                $this->assignmentMeta($assignment),
                                "assignment:{$assignment->id}:due:{$dueKey}:learner:{$daysUntilDue}",
                            );
                        }

                        continue;
                    }

                    $daysOverdue = (int) $dueDate->diffInDays($today);
                    if ($assignment->status !== 'overdue') {
                        $assignment->update(['status' => 'overdue']);
                    }

                    if ($daysOverdue === 1 || ($daysOverdue > 1 && ($daysOverdue - 1) % 7 === 0)) {
                        $week = (int) floor(($daysOverdue - 1) / 7) + 1;
                        $sent += (int) $this->notifications->notify(
                            $learner,
                            'course_overdue_reminder',
                            "Your course '{$module->title}' is overdue. Please continue your training.",
                            route('modules.show', $module),
                            $this->assignmentMeta($assignment),
                            "assignment:{$assignment->id}:due:{$dueKey}:learner-overdue-week:{$week}",
                        );
                    }

                    if ($daysOverdue >= 3 && ($daysOverdue - 3) % 7 === 0) {
                        $week = (int) floor(($daysOverdue - 3) / 7) + 1;
                        foreach ($this->notifications->courseInstructors($assignment) as $instructor) {
                            $sent += (int) $this->notifications->notify(
                                $instructor,
                                'learner_course_overdue',
                                "{$learner->name} has not completed '{$module->title}', which was due {$dueKey}.",
                                route('modules.show', $module),
                                $this->assignmentMeta($assignment),
                                "assignment:{$assignment->id}:due:{$dueKey}:instructor-overdue-week:{$week}",
                            );
                        }
                    }

                    if ($daysOverdue >= 7 && ($daysOverdue - 7) % 14 === 0) {
                        $period = (int) floor(($daysOverdue - 7) / 14) + 1;
                        foreach ($this->notifications->learnerManagers($learner, $assignment) as $manager) {
                            $sent += (int) $this->notifications->notify(
                                $manager,
                                'department_learner_course_overdue',
                                "{$learner->name} in your reporting line has overdue training for '{$module->title}'.",
                                route('modules.show', $module),
                                $this->assignmentMeta($assignment),
                                "assignment:{$assignment->id}:due:{$dueKey}:manager-overdue-period:{$period}",
                            );
                        }
                    }

                    if ($daysOverdue >= 14 && ($daysOverdue - 14) % 14 === 0) {
                        $period = (int) floor(($daysOverdue - 14) / 14) + 1;
                        foreach ($this->notifications->admins() as $admin) {
                            $sent += (int) $this->notifications->notify(
                                $admin,
                                'admin_learner_course_overdue',
                                "{$learner->name} has overdue training for '{$module->title}' (due {$dueKey}).",
                                route('reports.index'),
                                $this->assignmentMeta($assignment),
                                "assignment:{$assignment->id}:due:{$dueKey}:admin-overdue-period:{$period}",
                            );
                        }
                    }
                }
            });

        return $sent;
    }

    public function sendCertificateRenewalReminders(): int
    {
        $sent = 0;
        $today = CarbonImmutable::today();

        Certificate::with([
                'user.manager',
                'user.department.head',
                'module.creator',
                'module.advisors',
                'module.department.head',
                'issuer',
            ])
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '<=', $today->addDays(30)->toDateString())
            ->orderBy('id')
            ->chunkById(200, function ($certificates) use (&$sent, $today) {
                foreach ($certificates as $certificate) {
                    $learner = $certificate->user;
                    $module = $certificate->module;

                    if (! $learner || ! $module || ! $learner->hasRole('learner') || $learner->hasRole('admin')) {
                        continue;
                    }

                    if (Certificate::where('user_id', $certificate->user_id)
                        ->where('training_module_id', $certificate->training_module_id)
                        ->where(function ($query) use ($certificate) {
                            $query->where('issued_at', '>', $certificate->issued_at)
                                ->orWhere(function ($sameDay) use ($certificate) {
                                    $sameDay->where('issued_at', $certificate->issued_at)
                                        ->where('id', '>', $certificate->id);
                                });
                        })
                        ->exists()) {
                        continue;
                    }

                    $expiry = CarbonImmutable::parse($certificate->valid_until)->startOfDay();
                    $validUntil = $expiry->toDateString();
                    $meta = $this->certificateMeta($certificate);

                    if ($expiry->greaterThanOrEqualTo($today)) {
                        $daysUntilExpiry = (int) $today->diffInDays($expiry);

                        $sent += $this->autoEnrollForRenewal($certificate);

                        if (in_array($daysUntilExpiry, [30, 7, 1, 0], true)) {
                            $when = match ($daysUntilExpiry) {
                                30 => 'in 30 days',
                                7 => 'in 7 days',
                                1 => 'tomorrow',
                                default => 'today',
                            };

                            $sent += (int) $this->notifications->notify(
                                $learner,
                                'certificate_renewal_reminder',
                                "Your certificate for '{$module->title}' expires {$when} ({$validUntil}).",
                                route('certificates.index'),
                                $meta,
                                "certificate:{$certificate->id}:expiry:learner:{$daysUntilExpiry}",
                            );
                        }

                        if (in_array($daysUntilExpiry, [7, 0], true)) {
                            foreach ($this->certificateStaff($certificate) as $staff) {
                                $sent += (int) $this->notifications->notify(
                                    $staff,
                                    'learner_certificate_expiring',
                                    "{$learner->name}'s certificate for '{$module->title}' expires {$validUntil}.",
                                    route('modules.show', $module),
                                    $meta,
                                    "certificate:{$certificate->id}:expiry:staff:{$daysUntilExpiry}:{$staff->id}",
                                );
                            }
                        }

                        continue;
                    }

                    $daysExpired = (int) $expiry->diffInDays($today);
                    if ($daysExpired === 1 || ($daysExpired > 1 && ($daysExpired - 1) % 7 === 0)) {
                        $week = (int) floor(($daysExpired - 1) / 7) + 1;
                        $sent += (int) $this->notifications->notify(
                            $learner,
                            'certificate_expired',
                            "Your certificate for '{$module->title}' expired on {$validUntil}.",
                            route('certificates.index'),
                            $meta,
                            "certificate:{$certificate->id}:expiry:learner-expired-week:{$week}",
                        );
                    }

                    if ($daysExpired >= 7 && ($daysExpired - 7) % 14 === 0) {
                        $period = (int) floor(($daysExpired - 7) / 14) + 1;
                        foreach ($this->certificateStaff($certificate) as $staff) {
                            $sent += (int) $this->notifications->notify(
                                $staff,
                                'learner_certificate_expired',
                                "{$learner->name}'s certificate for '{$module->title}' expired on {$validUntil}.",
                                route('modules.show', $module),
                                $meta,
                                "certificate:{$certificate->id}:expiry:staff-expired-period:{$period}:{$staff->id}",
                            );
                        }
                    }

                    if ($daysExpired >= 30 && ($daysExpired - 30) % 30 === 0) {
                        $period = (int) floor(($daysExpired - 30) / 30) + 1;
                        foreach ($this->notifications->admins() as $admin) {
                            $sent += (int) $this->notifications->notify(
                                $admin,
                                'admin_learner_certificate_expired',
                                "{$learner->name}'s certificate for '{$module->title}' expired on {$validUntil}.",
                                route('reports.index'),
                                $meta,
                                "certificate:{$certificate->id}:expiry:admin-expired-period:{$period}:{$admin->id}",
                            );
                        }
                    }
                }
            });

        return $sent;
    }

    private function certificateStaff(Certificate $certificate)
    {
        $assignment = AssignedModule::with('assigner')
            ->where('user_id', $certificate->user_id)
            ->where('training_module_id', $certificate->training_module_id)
            ->first();

        $staff = $assignment
            ? $this->notifications->courseInstructors($assignment)
            : collect();

        if ($certificate->issuer && $certificate->issuer->hasAnyRole(['instructor', 'instructor_manager'])) {
            $staff->push($certificate->issuer);
        }

        $staff = $staff->merge($this->notifications->learnerManagers($certificate->user, $assignment));

        return $staff->filter(fn ($user) => $user->id !== $certificate->user_id)
            ->unique('id')
            ->values();
    }

    private function autoEnrollForRenewal(Certificate $certificate): int
    {
        return DB::transaction(function () use ($certificate) {
            $certificate = Certificate::with(['user.manager', 'user.department.head', 'module.creator', 'module.advisors', 'module.department.head', 'issuer'])
                ->lockForUpdate()
                ->find($certificate->id);

            if (! $certificate || CertificateRenewal::where('certificate_id', $certificate->id)->exists()) {
                return 0;
            }

            $learner = $certificate->user;
            $module = $certificate->module;

            if (! $learner || ! $module || ! $learner->hasRole('learner') || $learner->hasRole('admin')) {
                return 0;
            }

            $assignment = AssignedModule::where('user_id', $learner->id)
                ->where('training_module_id', $module->id)
                ->lockForUpdate()
                ->first();
            $snapshot = null;
            $renewalStatus = 'enrolled';

            if (! $assignment) {
                $cycleNumber = max(2, (int) $certificate->cycle_number + 1);
                $assignment = AssignedModule::create([
                    'training_module_id' => $module->id,
                    'user_id' => $learner->id,
                    'assigned_by' => $certificate->issued_by ?? $module->created_by ?? $learner->id,
                    'due_date' => $certificate->valid_until,
                    'status' => 'assigned',
                    'cycle_number' => $cycleNumber,
                ]);
            } elseif ($assignment->status === 'completed') {
                $snapshot = $this->progressSnapshot($assignment);
                $cycleNumber = max((int) $assignment->cycle_number + 1, (int) $certificate->cycle_number + 1);

                $this->resetCycleProgress($assignment);
                $assignment->update([
                    'cycle_number' => $cycleNumber,
                    'due_date' => $certificate->valid_until,
                    'status' => 'assigned',
                ]);
            } else {
                // An existing active enrollment already serves as the renewal course.
                $renewalStatus = 'already_enrolled';
                $cycleNumber = (int) $assignment->cycle_number;

                if (! $assignment->due_date || $assignment->due_date->greaterThan($certificate->valid_until)) {
                    $assignment->update(['due_date' => $certificate->valid_until]);
                }
            }

            CertificateRenewal::create([
                'certificate_id' => $certificate->id,
                'assigned_module_id' => $assignment->id,
                'cycle_number' => $cycleNumber,
                'valid_until' => $certificate->valid_until,
                'status' => $renewalStatus,
                'progress_snapshot' => $snapshot,
                'enrolled_at' => now(),
            ]);

            $message = $renewalStatus === 'enrolled'
                ? "You have been re-enrolled in '{$module->title}' ahead of your certificate expiry on {$certificate->valid_until->format('M d, Y')}. Please complete the refresher before then."
                : "Your certificate for '{$module->title}' is nearing expiry. Your existing course enrollment will count as your renewal training.";

            $meta = $this->certificateMeta($certificate) + [
                'assignment_id' => $assignment->id,
                'cycle_number' => $cycleNumber,
                'renewal_status' => $renewalStatus,
            ];

            $sent = (int) $this->notifications->notify(
                $learner,
                'certificate_renewal_enrollment',
                $message,
                route('modules.show', $module),
                $meta,
                "certificate:{$certificate->id}:auto-enrolled:learner",
            );

            if ($reviewer = $this->notifications->primaryCourseReviewer($assignment)) {
                $sent += (int) $this->notifications->notify(
                    $reviewer,
                    'learner_certificate_renewal_enrolled',
                    "{$learner->name} has been enrolled in '{$module->title}' for certificate renewal.",
                    route('modules.show', $module),
                    $meta,
                    "certificate:{$certificate->id}:auto-enrolled:reviewer:{$reviewer->id}",
                );
            }

            foreach ($this->notifications->learnerManagers($learner, $assignment) as $manager) {
                $sent += (int) $this->notifications->notify(
                    $manager,
                    'department_learner_certificate_renewal_enrolled',
                    "{$learner->name} has been enrolled in '{$module->title}' for certificate renewal.",
                    route('modules.show', $module),
                    $meta,
                    "certificate:{$certificate->id}:auto-enrolled:manager:{$manager->id}",
                );
            }

            return $sent;
        });
    }

    private function progressSnapshot(AssignedModule $assignment): array
    {
        $lessonIds = $assignment->module->lessons()->pluck('id');
        $quizIds = $assignment->module->quizzes()->pluck('id');
        $summary = app(ProgressService::class)->summary($assignment->user_id, $assignment->training_module_id);

        return [
            'cycle_number' => (int) $assignment->cycle_number,
            'status' => $assignment->status,
            'percentage' => $summary['percentage'],
            'completed_tasks' => $summary['completed_tasks'],
            'total_tasks' => $summary['total_tasks'],
            'lesson_completions' => LessonCompletion::where('user_id', $assignment->user_id)
                ->whereIn('lesson_id', $lessonIds)
                ->get(['lesson_id', 'status', 'reviewed_at'])
                ->toArray(),
            'quiz_attempts' => QuizAttempt::where('user_id', $assignment->user_id)
                ->whereIn('quiz_id', $quizIds)
                ->get(['quiz_id', 'score', 'status', 'attempt_number', 'submitted_at'])
                ->toArray(),
        ];
    }

    private function resetCycleProgress(AssignedModule $assignment): void
    {
        $module = $assignment->module;
        $lessonIds = $module->lessons()->pluck('id');
        $quizIds = $module->quizzes()->pluck('id');
        $questionIds = $quizIds->isEmpty()
            ? collect()
            : \App\Models\Question::whereIn('quiz_id', $quizIds)->pluck('id');

        LessonCompletion::where('user_id', $assignment->user_id)
            ->where('training_module_id', $module->id)
            ->delete();

        QuizAttempt::where('user_id', $assignment->user_id)
            ->whereIn('quiz_id', $quizIds)
            ->delete();

        if ($questionIds->isNotEmpty()) {
            UserAnswer::where('user_id', $assignment->user_id)
                ->whereIn('question_id', $questionIds)
                ->delete();
        }

        ModuleProgress::where('user_id', $assignment->user_id)
            ->where('training_module_id', $module->id)
            ->delete();

        ModuleCompletionApproval::where('user_id', $assignment->user_id)
            ->where('training_module_id', $module->id)
            ->delete();

        RetakeRequest::where('user_id', $assignment->user_id)
            ->where(function ($query) use ($module, $lessonIds, $quizIds) {
                $query->where(function ($q) use ($module) {
                    $q->where('requestable_type', \App\Models\TrainingModule::class)
                        ->where('requestable_id', $module->id);
                })->orWhere(function ($q) use ($lessonIds) {
                    $q->where('requestable_type', \App\Models\Lesson::class)
                        ->whereIn('requestable_id', $lessonIds);
                })->orWhere(function ($q) use ($quizIds) {
                    $q->where('requestable_type', \App\Models\Quiz::class)
                        ->whereIn('requestable_id', $quizIds);
                });
            })
            ->delete();

        app(ProgressService::class)->recalculate($assignment->user_id, $module->id);
    }

    private function assignmentMeta(AssignedModule $assignment): array
    {
        return [
            'learner_id' => $assignment->user_id,
            'learner_name' => $assignment->user?->name,
            'course_id' => $assignment->training_module_id,
            'course_title' => $assignment->module?->title,
            'due_date' => $assignment->due_date?->toDateString(),
        ];
    }

    private function certificateMeta(Certificate $certificate): array
    {
        return [
            'certificate_id' => $certificate->id,
            'certificate_number' => $certificate->certificate_number,
            'learner_id' => $certificate->user_id,
            'learner_name' => $certificate->user?->name,
            'course_id' => $certificate->training_module_id,
            'course_title' => $certificate->module?->title,
            'valid_until' => $certificate->valid_until?->toDateString(),
        ];
    }
}
