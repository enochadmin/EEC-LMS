<?php

namespace App\Http\Controllers;

use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Models\UserAnswer;
use App\Services\InstructorInsightsService;
use App\Services\ProgressService;
use App\Support\ModuleAccess;
use Illuminate\Http\Request;

class QuizApprovalController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage quizzes|assign modules|manage users|manage modules|issue certificates');
    }

    /**
     * Instructor queue for Quiz Approvals & Anytime Quiz Results.
     * Highlights lesson-linked quizzes required for lesson completion.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');
        $moduleIds = $isAdmin
            ? null
            : app(InstructorInsightsService::class)->managedModuleIds($user);

        $status = in_array($request->get('status'), ['pending_review', 'passed', 'failed', 'all'], true)
            ? $request->get('status')
            : 'pending_review';

        $scope = in_array($request->get('scope'), ['all', 'lesson', 'module'], true)
            ? $request->get('scope')
            : 'all';

        $search = trim((string) $request->get('search'));

        $base = function () use ($moduleIds, $scope) {
            return QuizAttempt::query()
                ->whereNotNull('submitted_at')
                ->whereHas('quiz', function ($q) use ($moduleIds, $scope) {
                    if ($moduleIds !== null) {
                        $q->whereIn('training_module_id', $moduleIds);
                    }
                    if ($scope === 'lesson') {
                        $q->whereNotNull('lesson_id');
                    } elseif ($scope === 'module') {
                        $q->whereNull('lesson_id');
                    }
                });
        };

        $counts = [
            'pending_review' => $base()->where('status', 'pending_review')->count(),
            'passed' => $base()->where('status', 'passed')->count(),
            'failed' => $base()->where('status', 'failed')->count(),
            'all' => $base()->count(),
        ];

        $attempts = $base()
            ->with(['user.department', 'quiz.module.category', 'quiz.lesson'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($matching) use ($search) {
                    $matching->whereHas('user', function ($learner) use ($search) {
                        $learner->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                        ->orWhereHas('quiz', fn ($quiz) => $quiz->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('quiz.lesson', fn ($lesson) => $lesson->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('quiz.module', fn ($module) => $module->where('title', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending_review' THEN 0 ELSE 1 END")
            ->orderByDesc('submitted_at')
            ->paginate(15)
            ->appends([
                'status' => $status,
                'scope' => $scope,
                'search' => $search ?: null,
            ]);

        return view('approvals.quiz-index', [
            'attempts' => $attempts,
            'counts' => $counts,
            'status' => $status,
            'scope' => $scope,
            'search' => $search,
            'isAdmin' => $isAdmin,
        ]);
    }

    /**
     * Detailed view of a learner's quiz attempt & results (accessible anytime by instructors).
     */
    public function show(Request $request, QuizAttempt $attempt)
    {
        $attempt->load([
            'user.department',
            'quiz.module.category',
            'quiz.lesson',
            'quiz.questions.options',
        ]);

        abort_if(! $attempt->quiz, 404);
        abort_unless(
            ModuleAccess::canReviewModule($request->user(), (int) $attempt->quiz->training_module_id),
            403,
            'You are not assigned to review this course.'
        );

        $questionIds = $attempt->quiz->questions->pluck('id');
        $userAnswers = UserAnswer::where('user_id', $attempt->user_id)
            ->whereIn('question_id', $questionIds)
            ->get()
            ->keyBy('question_id');

        $attemptHistory = QuizAttempt::where('user_id', $attempt->user_id)
            ->where('quiz_id', $attempt->quiz_id)
            ->whereNotNull('submitted_at')
            ->orderByDesc('attempt_number')
            ->get();

        $lessonCompletion = $attempt->quiz->lesson_id
            ? LessonCompletion::where('user_id', $attempt->user_id)
                ->where('lesson_id', $attempt->quiz->lesson_id)
                ->first()
            : null;

        return view('approvals.quiz-show', [
            'attempt' => $attempt,
            'userAnswers' => $userAnswers,
            'attemptHistory' => $attemptHistory,
            'lessonCompletion' => $lessonCompletion,
        ]);
    }

    /**
     * Approve a learner's quiz attempt (marks passed and recalculates course progress).
     */
    public function approve(Request $request, QuizAttempt $attempt)
    {
        $attempt->load('quiz');
        abort_if(! $attempt->quiz, 404);
        abort_unless(
            ModuleAccess::canReviewModule($request->user(), (int) $attempt->quiz->training_module_id),
            403,
            'You are not assigned to review this course.'
        );

        $data = $request->validate([
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $finalScore = array_key_exists('score', $data) && $data['score'] !== null
            ? (float) $data['score']
            : max((float) ($attempt->score ?? 0), (float) $attempt->quiz->passing_score);

        $attempt->update([
            'status' => 'passed',
            'score' => $finalScore,
        ]);

        app(ProgressService::class)->recalculate($attempt->user_id, $attempt->quiz->training_module_id);

        return redirect()->back()->with('status', __('Quiz attempt approved and marked as passed.'));
    }

    /**
     * Reject / mark a learner's quiz attempt as failed.
     */
    public function reject(Request $request, QuizAttempt $attempt)
    {
        $attempt->load('quiz');
        abort_if(! $attempt->quiz, 404);
        abort_unless(
            ModuleAccess::canReviewModule($request->user(), (int) $attempt->quiz->training_module_id),
            403,
            'You are not assigned to review this course.'
        );

        $attempt->update([
            'status' => 'failed',
        ]);

        app(ProgressService::class)->recalculate($attempt->user_id, $attempt->quiz->training_module_id);

        return redirect()->back()->with('status', __('Quiz attempt marked as failed.'));
    }
}
