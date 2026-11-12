<?php

namespace App\Http\Controllers;

use App\Models\AssignedModule;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\RetakeRequest;
use App\Models\TrainingModule;
use App\Support\ModuleAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class RetakeRequestController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage users|assign modules')->only(['index', 'approve', 'reject', 'update']);
        $this->middleware('role:learner')->only(['store']);
    }

    public function store(Request $request)
    {
        abort_if($request->user()->hasRole('admin'), 403, 'Administrators cannot submit learner retake requests.');

        $data = $request->validate([
            'requestable_type' => ['required', 'string', 'in:quiz,lesson,module'],
            'requestable_id' => ['required', 'integer'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $typeMap = [
            'quiz' => Quiz::class,
            'lesson' => Lesson::class,
            'module' => TrainingModule::class,
        ];

        $modelClass = $typeMap[$data['requestable_type']];
        $model = $modelClass::findOrFail($data['requestable_id']);

        $module = match (true) {
            $model instanceof TrainingModule => $model,
            $model instanceof Quiz, $model instanceof Lesson => $model->module,
            default => null,
        };

        abort_unless(
            $module && AssignedModule::where('user_id', $request->user()->id)
                ->where('training_module_id', $module->id)
                ->exists(),
            403,
            'You must be enrolled in this course to request a retake.'
        );

        $retakeRequest = RetakeRequest::firstOrCreate(
            [
                'user_id' => auth()->id(),
                'requestable_type' => $modelClass,
                'requestable_id' => $model->id,
                'status' => 'pending',
            ],
            [
                'reason' => $data['reason'],
            ]
        );

        if ($retakeRequest->wasRecentlyCreated) {
            app(\App\Services\NotificationService::class)->retakeRequested($retakeRequest);
            \Illuminate\Support\Facades\Log::info("Retake requested by user " . auth()->id() . " for " . $data['requestable_type'] . " " . $model->id);
        }

        return redirect()->back()->with('status', 'Retake request submitted successfully. Waiting for approval.');
    }

    /**
     * Retake requests, on the shared approval screen. Scoped to the courses the
     * reviewer manages so an instructor only sees their own learners.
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

        $scoped = fn (): Builder => RetakeRequest::query()
            ->when($moduleIds !== null, function (Builder $query) use ($moduleIds) {
                $query->where(function (Builder $group) use ($moduleIds) {
                    $group->whereHasMorph('requestable', [TrainingModule::class], fn (Builder $module) => $module->whereIn('id', $moduleIds))
                        ->orWhereHasMorph('requestable', [Quiz::class], fn (Builder $quiz) => $quiz->whereIn('training_module_id', $moduleIds))
                        ->orWhereHasMorph('requestable', [Lesson::class], fn (Builder $lesson) => $lesson->whereIn('training_module_id', $moduleIds));
                });
            });

        $counts = [
            'pending' => $scoped()->where('status', 'pending')->count(),
            'approved' => $scoped()->where('status', 'approved')->count(),
            'rejected' => $scoped()->where('status', 'rejected')->count(),
            'this_week' => $scoped()->where('approved_at', '>=', now()->startOfWeek())->count(),
        ];

        $requests = $scoped()
            ->with(['user.department', 'requestable', 'approver'])
            ->where('status', $status)
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->whereHas('user', function ($learner) use ($search) {
                    $learner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->appends(['status' => $status, 'search' => $search ?: null]);

        $items = $requests->through(function (RetakeRequest $row) {
            $isPending = $row->status === 'pending';
            $item = $row->requestable;

            $kind = match (true) {
                $item instanceof Quiz => __('Quiz retake'),
                $item instanceof Lesson => __('Lesson retake'),
                $item instanceof TrainingModule => __('Course retake'),
                default => __('Retake'),
            };

            $course = $item instanceof TrainingModule ? $item : $item?->module;

            return [
                'name' => $row->user?->name ?? __('Removed learner'),
                'kind' => $kind,
                'target' => $item->title ?? __('Item removed'),
                'source' => $course?->title,
                'detail' => $row->reason ? __('Learner says: :reason', ['reason' => $row->reason]) : null,
                'meta' => [
                    ['label' => __('Requested'), 'value' => $row->created_at?->format('j M Y, H:i')],
                    ['label' => __('Department'), 'value' => $row->user?->department?->name ?? __('—')],
                ],
                'warning' => null,
                'status' => $row->status,
                'decided_at' => $row->approved_at,
                'decided_by' => $row->approver?->name,
                'reason' => $row->decision_reason,
                'approve' => $isPending ? ['url' => route('retake-requests.approve', $row), 'method' => 'PATCH'] : null,
                'reject' => $isPending ? ['url' => route('retake-requests.reject', $row), 'method' => 'PATCH'] : null,
                'approve_fields' => [],
            ];
        });

        return view('approvals.index', [
            'pageTitle' => __('Retake requests'),
            'pageSubtitle' => $isAdmin
                ? __('Every request to redo a lesson, quiz or course.')
                : __('Requests from the courses you manage.'),
            'eyebrow' => __('Approvals'),
            'routeName' => 'retake-requests.index',
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
            'items' => $items,
            'canDecide' => true,
            'emptyTitle' => $status === 'pending' ? __('No retakes waiting') : __('Nothing here'),
            'emptyHint' => $status === 'pending'
                ? __('A learner can ask to redo work from the course player.')
                : __('Earlier decisions are kept as history.'),
        ]);
    }

    public function approve(Request $request, RetakeRequest $retakeRequest)
    {
        return $this->decide($request, $retakeRequest, 'approved');
    }

    public function reject(Request $request, RetakeRequest $retakeRequest)
    {
        return $this->decide($request, $retakeRequest, 'rejected');
    }

    /**
     * Backwards-compatible endpoint: the decision comes in the payload.
     */
    public function update(Request $request, RetakeRequest $retakeRequest)
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
        ]);

        return $this->decide($request, $retakeRequest, $data['status']);
    }

    private function decide(Request $request, RetakeRequest $retakeRequest, string $status)
    {
        if (! $request->user()->can('manage users') && ! $request->user()->can('assign modules')) {
            abort(403);
        }

        $item = $retakeRequest->requestable;
        $moduleId = $item instanceof TrainingModule
            ? $item->id
            : ($item?->training_module_id ?? $item?->module?->id);

        abort_unless(
            $moduleId && ModuleAccess::canReviewModule($request->user(), (int) $moduleId),
            403,
            'You are not assigned to review this course.'
        );

        if ($retakeRequest->status !== 'pending') {
            return redirect()->back()->with('status', 'This request has already been decided.');
        }

        $reason = null;

        if ($status === 'rejected') {
            $data = $request->validate([
                'reason' => ['required', 'string', 'max:1000'],
            ], [
                'reason.required' => 'Give the learner a reason so they know what to do next.',
            ]);

            $reason = $data['reason'];
        }

        $retakeRequest->update([
            'status' => $status,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'decision_reason' => $reason,
        ]);

        if ($status === 'approved') {
            // Reset the progress/completion for the item
            $this->resetProgress($retakeRequest);

            // Rebuild progress from whatever is still completed.
            $item = $retakeRequest->requestable;
            $moduleId = $item instanceof TrainingModule
                ? $item->id
                : ($item?->module?->id);

            if ($moduleId) {
                app(\App\Services\ProgressService::class)->recalculate($retakeRequest->user_id, $moduleId);
            }
        }

        // Notify learner about response
        app(\App\Services\NotificationService::class)->retakeDecided($retakeRequest);

        return redirect()->back()->with('status', 'Request ' . $status . '.');
    }

    private function resetProgress(RetakeRequest $req)
    {
        $user = $req->user;
        $item = $req->requestable;

        if ($item instanceof Quiz) {
            \App\Models\UserAnswer::where('user_id', $user->id)
                ->whereIn('question_id', $item->questions->pluck('id'))
                ->delete();

            \App\Models\QuizAttempt::where('user_id', $user->id)
                ->where('quiz_id', $item->id)
                ->delete();
        } elseif ($item instanceof Lesson) {
            \App\Models\LessonCompletion::where('user_id', $user->id)
                ->where('lesson_id', $item->id)
                ->delete();
        } elseif ($item instanceof TrainingModule) {
            \App\Models\LessonCompletion::where('user_id', $user->id)
                ->where('training_module_id', $item->id)
                ->delete();

            $quizIds = $item->quizzes()->pluck('id');
            if ($quizIds->isNotEmpty()) {
                \App\Models\QuizAttempt::where('user_id', $user->id)
                    ->whereIn('quiz_id', $quizIds)
                    ->delete();

                $questionIds = \App\Models\Question::whereIn('quiz_id', $quizIds)->pluck('id');
                if ($questionIds->isNotEmpty()) {
                    \App\Models\UserAnswer::where('user_id', $user->id)
                        ->whereIn('question_id', $questionIds)
                        ->delete();
                }
            }

            \App\Models\ModuleCompletionApproval::where('user_id', $user->id)
                ->where('training_module_id', $item->id)
                ->delete();

            \App\Models\AssignedModule::where('user_id', $user->id)
                ->where('training_module_id', $item->id)
                ->update(['status' => 'in_progress']);
        }
    }
}
