<?php

namespace App\Services;

use App\Models\AssignedModule;
use App\Models\ModuleCompletionApproval;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Course prerequisites — one place that answers "has this learner finished
 * what comes first?".
 *
 * Completion is read from the learner's own history, never from a flag on the
 * course: a course counts as completed when the instructor approved the
 * completion request (module_completion_approvals) or the enrollment is marked
 * completed (assigned_modules). Both are written together by the approval
 * workflow, so either row is a valid signal.
 *
 * Every gate — self enrollment, instructor approval, instructor assignment and
 * the catalogue UI — must call this service, so the rule cannot drift between
 * screens.
 */
class PrerequisiteService
{
    /** Cache of completed module ids per user for the current request. */
    protected array $completedCache = [];

    /**
     * Modules this learner has completed, across both history tables.
     *
     * @return array<int, int>
     */
    public function completedModuleIds(int $userId): array
    {
        if (array_key_exists($userId, $this->completedCache)) {
            return $this->completedCache[$userId];
        }

        $approved = ModuleCompletionApproval::where('user_id', $userId)
            ->where('status', 'approved')
            ->pluck('training_module_id');

        $assigned = AssignedModule::where('user_id', $userId)
            ->where('status', 'completed')
            ->pluck('training_module_id');

        return $this->completedCache[$userId] = $approved
            ->merge($assigned)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function hasCompleted(int $userId, int $moduleId): bool
    {
        return in_array((int) $moduleId, $this->completedModuleIds($userId), true);
    }

    /**
     * When each completed module was finished: module id => Carbon.
     *
     * @return array<int, \Illuminate\Support\Carbon>
     */
    public function completionDates(int $userId): array
    {
        $dates = [];

        // Assignment rows are the fallback signal and also the older history.
        foreach (AssignedModule::where('user_id', $userId)->where('status', 'completed')->get() as $assignment) {
            $dates[(int) $assignment->training_module_id] = $assignment->updated_at;
        }

        // An approved request carries the real sign-off date, so it wins.
        foreach (ModuleCompletionApproval::where('user_id', $userId)->where('status', 'approved')->get() as $approval) {
            $dates[(int) $approval->training_module_id] = $approval->approved_at ?? $approval->updated_at;
        }

        return $dates;
    }

    /**
     * Prerequisites of the module this learner has not completed yet.
     *
     * @param  array<int, int>|null  $completedIds  Pre-loaded history for list screens.
     * @return Collection<int, TrainingModule>
     */
    public function missingFor(User $user, TrainingModule $module, ?array $completedIds = null): Collection
    {
        $completed = $completedIds ?? $this->completedModuleIds($user->id);

        $prerequisites = $module->relationLoaded('prerequisites')
            ? $module->prerequisites
            : $module->prerequisites()->orderBy('title')->get();

        return $prerequisites
            ->reject(fn (TrainingModule $prerequisite) => in_array((int) $prerequisite->id, $completed, true))
            ->values();
    }

    public function isEligible(User $user, TrainingModule $module): bool
    {
        return $this->missingFor($user, $module)->isEmpty();
    }

    /**
     * Annotate a list of modules with their prerequisite state in one pass, so
     * catalogue screens stay at two queries instead of two per card.
     *
     * @param  iterable<TrainingModule>  $modules
     * @return array<int, array{prerequisites: Collection, missing: Collection, locked: bool}>
     */
    public function stateFor(User $user, iterable $modules): array
    {
        $completed = $this->completedModuleIds($user->id);
        $state = [];

        foreach ($modules as $module) {
            $prerequisites = $module->relationLoaded('prerequisites')
                ? $module->prerequisites
                : $module->prerequisites()->orderBy('title')->get();

            $missing = $prerequisites
                ->reject(fn (TrainingModule $prerequisite) => in_array((int) $prerequisite->id, $completed, true))
                ->values();

            $state[(int) $module->id] = [
                'prerequisites' => $prerequisites,
                'missing' => $missing,
                'locked' => $missing->isNotEmpty(),
                'completed_ids' => $completed,
            ];
        }

        return $state;
    }

    /**
     * A readable reason to show the learner when a gate blocks them.
     */
    public function blockMessage(Collection $missing): string
    {
        $titles = $missing->pluck('title')->implode(', ');

        return $missing->count() === 1
            ? "Complete the prerequisite course first: {$titles}."
            : "Complete these prerequisite courses first: {$titles}.";
    }

    /**
     * Modules that (transitively) depend on the given module. Making any of
     * them a prerequisite of $module would close a loop, so they are excluded
     * from the prerequisite picker.
     *
     * @return array<int, int>
     */
    public function cycleRiskIds(TrainingModule $module): array
    {
        $risk = [];
        $queue = [$module->id];
        $seen = [(int) $module->id => true];

        while ($queue !== []) {
            $current = array_shift($queue);

            $dependencies = \Illuminate\Support\Facades\DB::table('module_prerequisites')
                ->where('prerequisite_module_id', $current)
                ->pluck('training_module_id');

            foreach ($dependencies as $dependencyId) {
                $dependencyId = (int) $dependencyId;

                if (isset($seen[$dependencyId])) {
                    continue;
                }

                $seen[$dependencyId] = true;
                $risk[] = $dependencyId;
                $queue[] = $dependencyId;
            }
        }

        return $risk;
    }

    /**
     * Courses valid as a prerequisite of $module: everything except itself and
     * anything that already depends on it.
     *
     * @return Collection<int, TrainingModule>
     */
    public function selectableModules(TrainingModule $module): Collection
    {
        $excluded = array_merge([$module->id], $this->cycleRiskIds($module));

        return TrainingModule::whereNotIn('id', $excluded)
            ->orderBy('title')
            ->get(['id', 'title', 'status']);
    }

    /**
     * Guard used on save: reject a prerequisite set that would create a loop
     * or point the course at itself.
     *
     * @param  array<int, int|string>  $prerequisiteIds
     * @return array<int, int> The offending ids (empty when the set is safe).
     */
    public function invalidPrerequisiteIds(TrainingModule $module, array $prerequisiteIds): array
    {
        $blocked = array_merge([(int) $module->id], $this->cycleRiskIds($module));

        return collect($prerequisiteIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => in_array($id, $blocked, true))
            ->unique()
            ->values()
            ->all();
    }

    public function forgetCachedHistory(): void
    {
        $this->completedCache = [];
    }
}
