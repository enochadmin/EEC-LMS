<?php

namespace App\Services;

use App\Models\AssignedModule;
use App\Models\Certificate;
use App\Models\EnrollmentRequest;
use App\Models\LearningTimeLog;
use App\Models\ModuleCompletionApproval;
use App\Models\ModuleProgress;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * The learner's own record of what they have done.
 *
 * Completed courses are the same rows that satisfy prerequisites, so the
 * history page and the enrolment gate can never disagree: an approved
 * completion request (or an enrollment marked completed) is what counts.
 */
class LearningHistoryService
{
    /**
     * @return array{
     *     completed: Collection,
     *     in_progress: Collection,
     *     requested: Collection,
     *     stats: array<string, int|float>
     * }
     */
    public function summary(User $user, int $limit = 0): array
    {
        $completed = $this->completedCourses($user);

        $inProgress = AssignedModule::with(['module.category', 'module.creator'])
            ->where('user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->whereHas('module')
            ->latest()
            ->get()
            ->map(function (AssignedModule $assignment) use ($user) {
                return [
                    'assignment' => $assignment,
                    'module' => $assignment->module,
                    'progress' => $this->progressFor($user, $assignment->training_module_id),
                ];
            })
            ->sortByDesc(fn (array $row) => $row['progress']['percentage'] ?? 0)
            ->values();

        $requested = EnrollmentRequest::with(['module.category'])
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->filter(fn (EnrollmentRequest $request) => $request->module !== null)
            ->values();

        $stats = [
            'completed' => $completed->count(),
            'in_progress' => $inProgress->count(),
            'certificates' => Certificate::where('user_id', $user->id)->count(),
            'learning_minutes' => (int) round(
                LearningTimeLog::where('user_id', $user->id)->sum('seconds') / 60
            ),
            'learning_hours' => round(
                LearningTimeLog::where('user_id', $user->id)->sum('seconds') / 3600,
                1
            ),
        ];

        return [
            'completed' => $limit > 0 ? $completed->take($limit)->values() : $completed,
            'in_progress' => $limit > 0 ? $inProgress->take($limit)->values() : $inProgress,
            'requested' => $requested,
            'stats' => $stats,
        ];
    }

    /**
     * Completed courses, newest first, with the sign-off date and certificate.
     */
    public function completedCourses(User $user, int $limit = 0): Collection
    {
        $certificates = Certificate::where('user_id', $user->id)
            ->get()
            ->keyBy('training_module_id');

        $approvals = ModuleCompletionApproval::with(['module.category', 'approver'])
            ->where('user_id', $user->id)
            ->where('status', 'approved')
            ->get()
            ->keyBy('training_module_id');

        $rows = collect();

        foreach ($approvals as $moduleId => $approval) {
            if (! $approval->module) {
                continue;
            }

            $rows->push($this->historyRow(
                $user,
                $approval->module,
                $approval->approved_at ?? $approval->updated_at,
                $approval->approver?->name,
                $certificates->get($moduleId),
            ));
        }

        // Legacy or manually completed enrollments that have no approval row.
        $fallback = AssignedModule::with(['module.category'])
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->get();

        foreach ($fallback as $assignment) {
            if (! $assignment->module || $approvals->has($assignment->training_module_id)) {
                continue;
            }

            $rows->push($this->historyRow(
                $user,
                $assignment->module,
                $assignment->updated_at,
                null,
                $certificates->get($assignment->training_module_id),
            ));
        }

        $rows = $rows->sortByDesc(fn (array $row) => $row['completed_at']?->timestamp ?? 0)->values();

        return $limit > 0 ? $rows->take($limit)->values() : $rows;
    }

    protected function historyRow(
        User $user,
        TrainingModule $module,
        $completedAt,
        ?string $approvedBy,
        ?Certificate $certificate
    ): array {
        return [
            'module' => $module,
            'completed_at' => $completedAt,
            'approved_by' => $approvedBy,
            'certificate' => $certificate,
            'progress' => $this->progressFor($user, $module->id),
            'prerequisites' => $module->prerequisites()->orderBy('title')->get(['training_modules.id', 'title']),
        ];
    }

    protected function progressFor(User $user, int $moduleId): ?ModuleProgress
    {
        return ModuleProgress::where('user_id', $user->id)
            ->where('training_module_id', $moduleId)
            ->first();
    }
}
