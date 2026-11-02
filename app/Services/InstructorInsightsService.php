<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\LessonCompletion;
use App\Models\ModuleCompletionApproval;
use App\Models\ModuleProgress;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Everything an instructor needs to see about the courses they are responsible
 * for: the courses themselves (created by them, courses they advise, or courses
 * they have enrolled learners into), how each one is doing, who the top
 * performer is, where attention is needed and what to do next.
 *
 * Completion comes from module_progress restricted to real enrolments — the
 * same number the learner sees — so a course can never look better here than it
 * does to the people taking it.
 */
class InstructorInsightsService
{
    public const HEALTH_DOING_WELL = 'doing_well';

    public const HEALTH_STEADY = 'steady';

    public const HEALTH_ATTENTION = 'attention';

    public const HEALTH_IDLE = 'idle';

    /**
     * Courses this instructor owns, advises, or has enrolled learners into.
     */
    public function managedModules(User $instructor): Collection
    {
        return TrainingModule::query()
            ->where(fn (Builder $query) => $this->scopeToInstructor($query, $instructor))
            ->with('category')
            ->withCount(['assignments', 'lessons', 'quizzes'])
            ->orderBy('title')
            ->get();
    }

    /**
     * @return array<int, int>
     */
    public function managedModuleIds(User $instructor): array
    {
        return TrainingModule::query()
            ->where(fn (Builder $query) => $this->scopeToInstructor($query, $instructor))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    protected function scopeToInstructor(Builder $query, User $instructor): void
    {
        $query->where('created_by', $instructor->id)
            ->orWhereHas('advisors', fn (Builder $advisors) => $advisors->whereKey($instructor->id))
            ->orWhereHas('assignments', fn (Builder $assignments) => $assignments->where('assigned_by', $instructor->id));
    }

    /**
     * One row per course: who is enrolled, how far they got, what is waiting
     * for review, and a plain-language health verdict.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function courseStats(Collection $modules): Collection
    {
        if ($modules->isEmpty()) {
            return collect();
        }

        $moduleIds = $modules->pluck('id')->all();

        $progress = ModuleProgress::query()
            ->enrolledOnly()
            ->whereIn('training_module_id', $moduleIds)
            ->selectRaw('training_module_id')
            ->selectRaw('AVG(percentage) as avg_progress')
            ->selectRaw('COUNT(*) as tracked')
            ->selectRaw('COUNT(CASE WHEN percentage >= 100 THEN 1 END) as completed')
            ->selectRaw('COUNT(CASE WHEN percentage > 0 AND percentage < 100 THEN 1 END) as in_progress')
            ->groupBy('training_module_id')
            ->get()
            ->keyBy('training_module_id');

        $lessonReviews = LessonCompletion::query()
            ->whereIn('training_module_id', $moduleIds)
            ->where('status', 'pending')
            ->selectRaw('training_module_id, COUNT(*) as total')
            ->groupBy('training_module_id')
            ->pluck('total', 'training_module_id');

        $completionReviews = ModuleCompletionApproval::query()
            ->whereIn('training_module_id', $moduleIds)
            ->where('status', 'pending')
            ->selectRaw('training_module_id, COUNT(*) as total')
            ->groupBy('training_module_id')
            ->pluck('total', 'training_module_id');

        // Best score per learner per quiz: a failed retry should not drag a
        // course's quiz average below the learner's real level.
        $quizBest = DB::table('quiz_attempts')
            ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->whereIn('quizzes.training_module_id', $moduleIds)
            ->selectRaw('quizzes.training_module_id as module_id')
            ->selectRaw('quiz_attempts.user_id')
            ->selectRaw('MAX(quiz_attempts.score) as best_score')
            ->groupBy('quizzes.training_module_id', 'quiz_attempts.user_id')
            ->get();

        return $modules->map(function (TrainingModule $module) use ($progress, $lessonReviews, $completionReviews, $quizBest) {
            $row = $progress->get($module->id);

            $learners = (int) $module->assignments_count;
            $completed = (int) ($row->completed ?? 0);
            $avgProgress = round((float) ($row->avg_progress ?? 0), 1);
            $lessonPending = (int) ($lessonReviews[$module->id] ?? 0);
            $completionPending = (int) ($completionReviews[$module->id] ?? 0);
            $pendingReviews = $lessonPending + $completionPending;
            $completionRate = $learners > 0 ? round(min(100, ($completed / $learners) * 100), 1) : 0.0;

            $moduleQuizScores = $quizBest->where('module_id', $module->id)->pluck('best_score');
            $avgQuiz = $moduleQuizScores->isNotEmpty() ? round((float) $moduleQuizScores->avg(), 1) : null;

            [$health, $reason] = $this->verdict($module, $learners, $completionRate, $pendingReviews);

            return [
                'module' => $module,
                'learners' => $learners,
                'completed' => $completed,
                'in_progress' => (int) ($row->in_progress ?? 0),
                'avg_progress' => $avgProgress,
                'completion_rate' => $completionRate,
                'avg_quiz' => $avgQuiz,
                'pending_lessons' => $lessonPending,
                'pending_completions' => $completionPending,
                'pending_reviews' => $pendingReviews,
                'health' => $health,
                'reason' => $reason,
            ];
        })->values();
    }

    /**
     * @return array{0: string, 1: ?string}
     */
    protected function verdict(TrainingModule $module, int $learners, float $completionRate, int $pendingReviews): array
    {
        if ($learners === 0) {
            return [self::HEALTH_IDLE, __('No learners assigned yet')];
        }

        if ($pendingReviews > 0) {
            return [self::HEALTH_ATTENTION, trans_choice(
                ':count submission is waiting for your review|:count submissions are waiting for your review',
                $pendingReviews,
                ['count' => $pendingReviews]
            )];
        }

        if ($module->status !== 'published') {
            return [self::HEALTH_ATTENTION, __('Still :status while :count learners are enrolled', [
                'status' => $module->status,
                'count' => $learners,
            ])];
        }

        if ($completionRate < 25) {
            return [self::HEALTH_ATTENTION, __('Only :rate% of learners have finished', ['rate' => $completionRate])];
        }

        if ($completionRate >= 60) {
            return [self::HEALTH_DOING_WELL, __(':rate% completion', ['rate' => $completionRate])];
        }

        return [self::HEALTH_STEADY, __(':rate% completion', ['rate' => $completionRate])];
    }

    /**
     * The learner doing best across the instructor's courses: 70% weight on how
     * far through the material they are, 30% on their best quiz scores.
     *
     * @return array<string, mixed>|null
     */
    public function topPerformer(Collection $modules): ?array
    {
        if ($modules->isEmpty()) {
            return null;
        }

        $moduleIds = $modules->pluck('id')->all();

        $progressRows = ModuleProgress::query()
            ->enrolledOnly()
            ->whereIn('training_module_id', $moduleIds)
            ->get(['user_id', 'training_module_id', 'percentage']);

        if ($progressRows->isEmpty()) {
            return null;
        }

        $quizBest = DB::table('quiz_attempts')
            ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->whereIn('quizzes.training_module_id', $moduleIds)
            ->selectRaw('quiz_attempts.user_id')
            ->selectRaw('MAX(quiz_attempts.score) as best_score')
            ->groupBy('quiz_attempts.user_id')
            ->get();

        $ranked = $progressRows->groupBy('user_id')->map(function (Collection $rows, $userId) use ($quizBest) {
            $avgProgress = (float) $rows->avg('percentage');
            $scores = $quizBest->where('user_id', $userId)->pluck('best_score');
            $avgQuiz = $scores->isNotEmpty() ? (float) $scores->avg() : null;

            // Without quiz data, progress alone decides the ranking.
            $score = $avgProgress * 0.7 + ($avgQuiz ?? $avgProgress) * 0.3;

            return [
                'user_id' => (int) $userId,
                'avg_progress' => round($avgProgress, 1),
                'avg_quiz' => $avgQuiz !== null ? round($avgQuiz, 1) : null,
                'courses' => $rows->count(),
                'completed' => $rows->where('percentage', '>=', 100)->count(),
                'score' => round($score, 1),
                'best_module_id' => (int) $rows->sortByDesc('percentage')->first()->training_module_id,
            ];
        })->sortByDesc('score')->values();

        $best = $ranked->first();
        $learner = User::find($best['user_id']);
        $module = $modules->firstWhere('id', $best['best_module_id']);

        if (! $learner || ! $module) {
            return null;
        }

        return $best + [
            'user' => $learner,
            'module' => $module,
        ];
    }

    /**
     * Concrete next steps, most urgent first. Each one links to the screen that
     * fixes it, so the instructor can act instead of only reading a number.
     *
     * @return array<int, array{tone: string, text: string, url: ?string, label: ?string}>
     */
    public function recommendations(Collection $courses): array
    {
        $tips = [];

        $pendingLessons = (int) $courses->sum('pending_lessons');

        if ($pendingLessons > 0) {
            $tips[] = [
                'tone' => 'action',
                'text' => trans_choice(
                    ':count lesson submission is waiting for your review.|:count lesson submissions are waiting for your review.',
                    $pendingLessons,
                    ['count' => $pendingLessons]
                ),
                'url' => route('lesson-approvals.index'),
                'label' => __('Review lessons'),
            ];
        }

        $pendingCompletions = (int) $courses->sum('pending_completions');

        if ($pendingCompletions > 0) {
            $tips[] = [
                'tone' => 'action',
                'text' => trans_choice(
                    ':count course completion request needs a decision.|:count course completion requests need a decision.',
                    $pendingCompletions,
                    ['count' => $pendingCompletions]
                ),
                'url' => route('module-approvals.index'),
                'label' => __('Review completions'),
            ];
        }

        // The two worst-performing courses, with the reason spelled out.
        foreach ($courses->where('health', self::HEALTH_ATTENTION)->take(2) as $course) {
            $tips[] = [
                'tone' => 'warning',
                'text' => __(':course needs attention: :reason.', [
                    'course' => $course['module']->title,
                    'reason' => strtolower((string) $course['reason']),
                ]),
                'url' => route('modules.show', $course['module']),
                'label' => __('Open course'),
            ];
        }

        // Courses nobody is taking yet.
        foreach ($courses->where('learners', 0)->take(2) as $course) {
            $tips[] = [
                'tone' => 'tip',
                'text' => __(':course has no learners yet — assign it so it appears on their dashboard.', [
                    'course' => $course['module']->title,
                ]),
                'url' => route('modules.assign.index', $course['module']),
                'label' => __('Assign learners'),
            ];
        }

        // A course with no learner past the first quarter is usually a content
        // or sequencing problem rather than a motivation problem.
        $stalled = $courses->where('learners', '>', 0)
            ->where('avg_progress', '<', 25)
            ->where('pending_reviews', 0)
            ->take(1);

        foreach ($stalled as $course) {
            $tips[] = [
                'tone' => 'tip',
                'text' => __('Learners in :course average :rate% progress — check whether the first lesson is clear enough.', [
                    'course' => $course['module']->title,
                    'rate' => round($course['avg_progress']),
                ]),
                'url' => route('modules.show', $course['module']),
                'label' => __('Open course'),
            ];
        }

        // Courses without an assessment cannot prove learning happened.
        $noQuiz = $courses->where('learners', '>', 0)->filter(fn ($course) => $course['module']->quizzes_count === 0)->take(1);

        foreach ($noQuiz as $course) {
            $tips[] = [
                'tone' => 'tip',
                'text' => __(':course has no quiz yet — add a short one so completion means something.', [
                    'course' => $course['module']->title,
                ]),
                'url' => route('quizzes.create'),
                'label' => __('Add a quiz'),
            ];
        }

        if ($tips === []) {
            $tips[] = [
                'tone' => 'good',
                'text' => __('Everything is on track: no reviews are waiting and every course has learners.'),
                'url' => route('modules.index'),
                'label' => __('View courses'),
            ];
        }

        return array_slice($tips, 0, 6);
    }

    /**
     * Certificates this instructor signed off. Instructors never see the
     * institute-wide certificate count — only the ones they issued.
     */
    public function certificatesIssued(User $instructor): int
    {
        return Certificate::where('issued_by', $instructor->id)->count();
    }

    public function recentCertificates(User $instructor, int $limit = 5): Collection
    {
        return Certificate::with(['user', 'module'])
            ->where('issued_by', $instructor->id)
            ->latest('issued_at')
            ->take($limit)
            ->get();
    }

    /**
     * Everything the instructor dashboard renders, in one call.
     *
     * @return array<string, mixed>
     */
    public function overview(User $instructor): array
    {
        $modules = $this->managedModules($instructor);
        $courses = $this->courseStats($modules);
        $withLearners = $courses->where('learners', '>', 0);

        return [
            'courses' => $courses,
            'attention' => $courses->where('health', self::HEALTH_ATTENTION)
                ->sortByDesc('pending_reviews')
                ->values(),
            'top_performer' => $this->topPerformer($modules),
            'best_course' => $withLearners->sortByDesc('completion_rate')->first(),
            'recommendations' => $this->recommendations($courses),
            'certificates_issued' => $this->certificatesIssued($instructor),
            'recent_certificates' => $this->recentCertificates($instructor, 5),
            'totals' => [
                'courses' => $modules->count(),
                'learners' => (int) $courses->sum('learners'),
                'completed' => (int) $courses->sum('completed'),
                'pending_reviews' => (int) $courses->sum('pending_reviews'),
                'completion_rate' => round((float) ($withLearners->avg('completion_rate') ?? 0), 1),
            ],
        ];
    }
}


