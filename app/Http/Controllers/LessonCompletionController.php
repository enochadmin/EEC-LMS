<?php

namespace App\Http\Controllers;

use App\Models\CourseAssignment;
use App\Models\LearningTimeLog;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\LessonTimeSession;
use App\Models\ModuleCompletionApproval;
use App\Models\ModuleProgress;
use App\Services\NotificationService;
use App\Services\ProgressService;
use App\Support\ModuleAccess;
use Illuminate\Http\Request;

class LessonCompletionController extends Controller
{
    public function __construct()
    {
        // Anyone who can review a module can review its lesson submissions.
        $this->middleware('permission:manage users|manage modules|assign modules|issue certificates');
    }

    /**
     * Dedicated review queue for lesson completions.
     *
     * This used to sit inside the retake requests page. The two queues mean
     * different things (a retake hands work back, an approval signs it off),
     * so lesson approvals now have their own page.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');
        $moduleIds = $isAdmin
            ? null
            : app(\App\Services\InstructorInsightsService::class)->managedModuleIds($user);

        $status = in_array($request->get('status'), ['pending', 'approved', 'rejected'], true)
            ? $request->get('status')
            : 'pending';

        $search = trim((string) $request->get('search'));

        $scoped = function () use ($moduleIds) {
            return LessonCompletion::query()
                ->when($moduleIds !== null, fn ($query) => $query->whereIn('training_module_id', $moduleIds));
        };

        $counts = [
            'pending' => $scoped()->where('status', 'pending')->count(),
            'approved' => $scoped()->where('status', 'approved')->count(),
            'rejected' => $scoped()->where('status', 'rejected')->count(),
            'this_week' => $scoped()->where('reviewed_at', '>=', now()->startOfWeek())->count(),
        ];

        $completions = $scoped()
            ->with(['user.department', 'lesson', 'module.category', 'reviewer'])
            ->where('status', $status)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($matching) use ($search) {
                    $matching->whereHas('user', function ($learner) use ($search) {
                        $learner->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                        ->orWhereHas('lesson', fn ($lesson) => $lesson->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('module', fn ($module) => $module->where('title', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->appends(['status' => $status, 'search' => $search ?: null]);

        $items = $completions->through(function (LessonCompletion $completion) {
            $isPending = $completion->status === 'pending';
            $requestedAt = $completion->submitted_at ?? $completion->created_at;
            $timeSpent = $completion->elapsed_seconds !== null
                ? LessonTimeSession::formatDuration($completion->elapsed_seconds)
                : __('Not recorded');

            $warning = null;
            if ($completion->rush_flag === 'instant') {
                $warning = __('Instant completion flagged: :reason', ['reason' => $completion->rush_reason ?? __('Submitted under 30s')]);
            } elseif ($completion->rush_flag === 'fast') {
                $warning = __('Fast completion flagged: :reason', ['reason' => $completion->rush_reason ?? __('Completed unusually fast')]);
            }

            return [
                'name' => $completion->user?->name ?? __('Removed learner'),
                'kind' => __('Lesson sign-off'),
                'target' => $completion->lesson?->title ?? __('Lesson removed'),
                'source' => $completion->module?->title,
                'detail' => $completion->module?->category?->name,
                'detail_url' => route('lesson-approvals.show', $completion),
                'meta' => [
                    ['label' => __('Requested'), 'value' => $requestedAt?->format('j M Y, H:i')],
                    ['label' => __('Time spent'), 'value' => $timeSpent],
                    ['label' => __('Department'), 'value' => $completion->user?->department?->name ?? __('—')],
                ],
                'warning' => $warning,
                'status' => $completion->status,
                'decided_at' => $completion->reviewed_at,
                'decided_by' => $completion->reviewer?->name,
                'reason' => $completion->rejection_reason,
                'approve' => $isPending ? ['url' => route('lesson-completions.approve', $completion), 'method' => 'PATCH'] : null,
                'reject' => $isPending ? ['url' => route('lesson-completions.reject', $completion), 'method' => 'PATCH'] : null,
                'approve_fields' => [],
            ];
        });

        return view('approvals.index', [
            'pageTitle' => __('Lesson approvals'),
            'pageSubtitle' => $isAdmin
                ? __('Every lesson submission waiting for a reviewer.')
                : __('Submissions from the courses you manage.'),
            'eyebrow' => __('Approvals'),
            'routeName' => 'lesson-approvals.index',
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
            'items' => $items,
            'canDecide' => true,
            'emptyTitle' => $status === 'pending' ? __('No lessons waiting') : __('Nothing here'),
            'emptyHint' => $status === 'pending'
                ? __('Learners submit lessons from the course player; they land here.')
                : __('Earlier decisions are kept as history.'),
        ]);
    }

    /**
     * Detailed instructor review screen for a single lesson approval request.
     * Shows time spent (open -> submit + rush flags), assignments & feedback,
     * previous related modules completed, and approval requested timestamp.
     */
    public function show(Request $request, LessonCompletion $completion)
    {
        abort_unless(
            ModuleAccess::canReviewModule($request->user(), (int) $completion->training_module_id),
            403,
            'You are not assigned to review this course.'
        );

        $completion->load([
            'user.department',
            'lesson',
            'module.category',
            'module.prerequisites.category',
            'reviewer',
        ]);

        $learnerId = (int) $completion->user_id;
        $moduleId = (int) $completion->training_module_id;
        $lessonId = (int) $completion->lesson_id;

        $sessions = LessonTimeSession::where('user_id', $learnerId)
            ->where('lesson_id', $lessonId)
            ->orderByDesc('opened_at')
            ->get();

        $lessonLogSeconds = (int) LearningTimeLog::where('user_id', $learnerId)
            ->where('training_module_id', $moduleId)
            ->where('lesson_id', $lessonId)
            ->sum('seconds');

        $moduleLogSeconds = (int) LearningTimeLog::where('user_id', $learnerId)
            ->where('training_module_id', $moduleId)
            ->sum('seconds');

        $assignments = CourseAssignment::where('training_module_id', $moduleId)
            ->with([
                'submissions' => fn ($q) => $q->where('learner_id', $learnerId)
                    ->with(['reviewer', 'peerReviews.reviewer']),
            ])
            ->orderBy('due_at')
            ->get();

        $prerequisiteIds = $completion->module?->prerequisites->pluck('id')->all() ?? [];
        $prereqApprovals = empty($prerequisiteIds)
            ? collect()
            : ModuleCompletionApproval::where('user_id', $learnerId)
                ->whereIn('training_module_id', $prerequisiteIds)
                ->get()
                ->keyBy('training_module_id');
        $prereqProgress = empty($prerequisiteIds)
            ? collect()
            : ModuleProgress::where('user_id', $learnerId)
                ->whereIn('training_module_id', $prerequisiteIds)
                ->get()
                ->keyBy('training_module_id');

        $previousCompletedModules = ModuleCompletionApproval::with('module.category')
            ->where('user_id', $learnerId)
            ->where('status', 'approved')
            ->where('training_module_id', '!=', $moduleId)
            ->orderByDesc('approved_at')
            ->get();

        $courseLessons = Lesson::where('training_module_id', $moduleId)
            ->orderBy('order')
            ->get();
        $lessonCompletionMap = LessonCompletion::where('user_id', $learnerId)
            ->where('training_module_id', $moduleId)
            ->get()
            ->keyBy('lesson_id');

        return view('approvals.lesson-show', [
            'completion' => $completion,
            'sessions' => $sessions,
            'lessonLogSeconds' => $lessonLogSeconds,
            'moduleLogSeconds' => $moduleLogSeconds,
            'assignments' => $assignments,
            'prereqApprovals' => $prereqApprovals,
            'prereqProgress' => $prereqProgress,
            'previousCompletedModules' => $previousCompletedModules,
            'courseLessons' => $courseLessons,
            'lessonCompletionMap' => $lessonCompletionMap,
        ]);
    }

    /**
     * Approve a lesson completion. Progress is recalculated from tasks, never
     * from a fixed lesson/quiz split.
     */
    public function approve(Request $request, LessonCompletion $completion)
    {
        abort_unless(
            ModuleAccess::canReviewModule($request->user(), (int) $completion->training_module_id),
            403,
            'You are not assigned to review this course.'
        );

        if ($completion->status === 'approved') {
            return $this->respond($request, 'This lesson is already approved.');
        }

        $completion->update([
            'status' => 'approved',
            'rejection_reason' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $progress = app(ProgressService::class)
            ->recalculate($completion->user_id, $completion->training_module_id);

        app(NotificationService::class)->lessonDecided($completion);

        // When every task is done, open the module completion review automatically.
        $this->openModuleReviewIfComplete($completion, $progress);

        return $this->respond($request, 'Lesson completion approved.', [
            'module_id' => $completion->training_module_id,
            'percentage' => $progress->percentage,
        ]);
    }

    /**
     * Reject a lesson completion. The row is kept (with the reason) so the
     * learner can see why and resubmit.
     */
    public function reject(Request $request, LessonCompletion $completion)
    {
        abort_unless(
            ModuleAccess::canReviewModule($request->user(), (int) $completion->training_module_id),
            403,
            'You are not assigned to review this course.'
        );

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Please give the learner a reason for the rejection.',
        ]);

        $completion->update([
            'status' => 'rejected',
            'rejection_reason' => $data['reason'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        // Progress drops back if the lesson had already been counted.
        app(ProgressService::class)
            ->recalculate($completion->user_id, $completion->training_module_id);

        app(NotificationService::class)->lessonDecided($completion);

        return $this->respond($request, 'Lesson completion rejected. The learner has been notified.');
    }

    /**
     * Create (or reopen) the module completion review once all tasks are done.
     */
    protected function openModuleReviewIfComplete(LessonCompletion $completion, $progress): void
    {
        if (! $progress || (float) $progress->percentage < 100) {
            return;
        }

        $module = $completion->module;

        if (! $module) {
            return;
        }

        $unfinishedAssignments = $module->unfinishedRequiredAssignmentTitles((int) $completion->user_id);

        if ($unfinishedAssignments === null || $unfinishedAssignments !== []) {
            return;
        }

        $approval = ModuleCompletionApproval::firstOrNew([
            'training_module_id' => $module->id,
            'user_id' => $completion->user_id,
        ]);

        if ($approval->exists && in_array($approval->status, ['pending', 'approved'], true)) {
            return;
        }

        $approval->status = 'pending';
        $approval->approved_by = null;
        $approval->approved_at = null;
        $approval->notes = null;
        $approval->save();

        app(NotificationService::class)->moduleSubmitted($approval);
    }

    protected function respond(Request $request, string $message, array $extra = [])
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(array_merge(['status' => $message], $extra));
        }

        return redirect()->back()->with('status', $message);
    }
}
