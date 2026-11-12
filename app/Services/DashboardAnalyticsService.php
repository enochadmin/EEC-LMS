<?php

namespace App\Services;

use App\Models\AssignedModule;
use App\Models\LessonCompletion;
use App\Models\ModuleProgress;
use App\Models\QuizAttempt;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Role-scoped numbers behind the dashboard charts and gauges.
 *
 * The admin dashboard aggregates institute-wide; an instructor only counts the
 * courses they manage (created, advise, or enrolled into) and a learner only
 * their own rows. Keeping the scoping here means the three dashboards share one
 * chart shape instead of re-implementing the same grouping three times.
 */
class DashboardAnalyticsService
{
    /** Months of history the charts plot. */
    private const MONTHS = 12;

    /** Share of enrolments that must finish for the target to be met. */
    private const TARGET = 80;

    public function __construct(private InstructorInsightsService $insights)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function forLearner(User $user): array
    {
        $moduleIds = AssignedModule::where('user_id', $user->id)
            ->pluck('training_module_id')
            ->unique()
            ->values()
            ->all();

        $window = $this->window();

        $lessons = $this->bucket(
            LessonCompletion::query()
                ->where('status', 'approved')
                ->where('user_id', $user->id)
                ->where('created_at', '>=', $window['start'])
                ->get(['created_at']),
            $window['keys']
        );

        $attempts = $this->bucket(
            QuizAttempt::query()
                ->where('user_id', $user->id)
                ->whereNotNull('submitted_at')
                ->where('created_at', '>=', $window['start'])
                ->get(['created_at']),
            $window['keys']
        );

        return [
            'series' => [
                'labels' => $window['labels'],
                'periods' => $window['periods'],
                'primary' => $lessons,
                'secondary' => $attempts,
                'primary_label' => __('Lessons completed'),
                'secondary_label' => __('Quizzes taken'),
            ],
            'gauge' => $this->completion($moduleIds, $user->id),
            'due_soon' => $this->openAssignments($user)
                ->whereBetween('due_date', [now()->toDateString(), now()->addDays(14)->toDateString()])
                ->count(),
            'new_this_month' => AssignedModule::query()
                ->where('user_id', $user->id)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
            'certificates_this_month' => $user->certificates()
                ->where('issued_at', '>=', now()->startOfMonth()->toDateString())
                ->count(),
            'upcoming' => $this->openAssignments($user)
                ->with('module:id,title')
                ->orderBy('due_date')
                ->take(4)
                ->get(),
            'recommended' => $this->recommended($moduleIds),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forInstructor(User $user): array
    {
        $moduleIds = $this->insights->managedModuleIds($user);
        $window = $this->window();

        $enrolments = $this->bucket(
            AssignedModule::query()
                ->whereIn('training_module_id', $moduleIds)
                ->where('created_at', '>=', $window['start'])
                ->get(['created_at']),
            $window['keys']
        );

        $lessons = $this->bucket(
            LessonCompletion::query()
                ->where('status', 'approved')
                ->whereIn('training_module_id', $moduleIds)
                ->where('created_at', '>=', $window['start'])
                ->get(['created_at']),
            $window['keys']
        );

        return [
            'series' => [
                'labels' => $window['labels'],
                'periods' => $window['periods'],
                'primary' => $enrolments,
                'secondary' => $lessons,
                'primary_label' => __('Enrolments'),
                'secondary_label' => __('Lesson completions'),
            ],
            'gauge' => $this->completion($moduleIds),
            'new_courses_this_month' => TrainingModule::query()
                ->whereIn('id', $moduleIds)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
            'new_learners_this_month' => AssignedModule::query()
                ->whereIn('training_module_id', $moduleIds)
                ->where('created_at', '>=', now()->startOfMonth())
                ->distinct('user_id')
                ->count('user_id'),
        ];
    }

    /**
     * Enrolments still worth chasing: a due date, a status that is not
     * completed, and no progress row that already sits at 100%. The status
     * column can lag behind the progress row, which used to make finished
     * courses show up as "due soon".
     */
    private function openAssignments(User $user): \Illuminate\Database\Eloquent\Builder
    {
        return AssignedModule::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereNotExists(function ($query) use ($user) {
                $query->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('module_progress')
                    ->whereColumn('module_progress.training_module_id', 'assigned_modules.training_module_id')
                    ->where('module_progress.user_id', $user->id)
                    ->where('module_progress.percentage', '>=', 100);
            });
    }

    /**
     * Completion split for a set of courses, optionally for one learner.
     *
     * @param  array<int, int>|null  $moduleIds  null means every course.
     * @return array<string, int|float>
     */
    private function completion(?array $moduleIds, ?int $userId = null): array
    {
        $base = ModuleProgress::query()
            ->enrolledOnly()
            ->when($moduleIds !== null, fn ($query) => $query->whereIn('training_module_id', $moduleIds))
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId));

        $total = (clone $base)->count();
        $completed = (clone $base)->where('percentage', '>=', 100)->count();
        $inProgress = (clone $base)
            ->where('percentage', '>', 0)
            ->where('percentage', '<', 100)
            ->count();
        $average = (float) ((clone $base)->avg('percentage') ?? 0);

        return [
            'target' => self::TARGET,
            'total' => $total,
            'completed' => $completed,
            'in_progress' => $inProgress,
            'not_started' => max($total - $completed - $inProgress, 0),
            'avg_progress' => round($average, 1),
            'rate' => $total > 0 ? round(($completed / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * Published courses the learner is not enrolled in yet.
     *
     * @param  array<int, int>  $excludeIds
     * @return Collection<int, TrainingModule>
     */
    private function recommended(array $excludeIds, int $limit = 3): Collection
    {
        return TrainingModule::query()
            ->with('category')
            ->withCount('assignments as learners_count')
            ->where('status', 'published')
            ->when($excludeIds !== [], fn ($query) => $query->whereNotIn('id', $excludeIds))
            ->orderByDesc('learners_count')
            ->orderBy('title')
            ->take($limit)
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function window(): array
    {
        $months = collect(range(self::MONTHS - 1, 0))
            ->map(fn (int $offset) => now()->startOfMonth()->subMonthsNoOverflow($offset));

        return [
            'start' => $months->first(),
            'keys' => $months->map(fn ($month) => $month->format('Y-m'))->all(),
            'labels' => $months->map(fn ($month) => $month->format('M'))->all(),
            'periods' => $months->map(fn ($month) => $month->format('M Y'))->all(),
        ];
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<int, int>
     */
    private function bucket(Collection $rows, array $keys): array
    {
        $counts = $rows
            ->groupBy(fn ($row) => optional($row->created_at)->format('Y-m'))
            ->map(fn (Collection $group) => $group->count());

        return array_map(fn (string $key) => (int) ($counts[$key] ?? 0), $keys);
    }
}