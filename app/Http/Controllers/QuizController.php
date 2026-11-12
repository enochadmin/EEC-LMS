<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\QuizAttemptService;
use Illuminate\Support\Facades\Schema;
use App\Models\TrainingModule;
use App\Models\UserAnswer;
use App\Support\ModuleAccess;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage quizzes')->except(['take', 'submit']);
    }

    /**
     * Quizzes grouped the way they are actually taught: course, then lesson.
     * Each quiz carries its own attempt numbers so the list doubles as a
     * health report.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->get('search'));

        $moduleIds = $user->hasRole('admin')
            ? null
            : app(\App\Services\InstructorInsightsService::class)->managedModuleIds($user);

        $quizzes = Quiz::query()
            ->with(['module.category', 'lesson'])
            ->withCount('questions')
            ->when($moduleIds !== null, fn ($scoped) => $scoped->whereIn('training_module_id', $moduleIds))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($matching) use ($search) {
                    $matching->where('title', 'like', "%{$search}%")
                        ->orWhereHas('module', fn ($module) => $module->where('title', 'like', "%{$search}%"));
                });
            })
            ->orderBy('training_module_id')
            ->orderBy('lesson_id')
            ->orderBy('title')
            ->get();

        $attempts = QuizAttempt::query()
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->whereNotNull('submitted_at')
            ->select('quiz_id')
            ->selectRaw('COUNT(*) as attempts')
            ->selectRaw('COUNT(DISTINCT user_id) as takers')
            ->selectRaw("SUM(CASE WHEN status = 'passed' THEN 1 ELSE 0 END) as passed")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->selectRaw('AVG(score) as average')
            ->groupBy('quiz_id')
            ->get()
            ->keyBy('quiz_id');

        $rows = $quizzes->map(function (Quiz $quiz) use ($attempts) {
            $stat = $attempts->get($quiz->id);
            $total = (int) ($stat->attempts ?? 0);
            $passed = (int) ($stat->passed ?? 0);

            return [
                'quiz' => $quiz,
                'attempts' => $total,
                'takers' => (int) ($stat->takers ?? 0),
                'passed' => $passed,
                'failed' => (int) ($stat->failed ?? 0),
                'average' => $stat && $stat->average !== null ? round((float) $stat->average, 1) : null,
                'pass_rate' => $total > 0 ? round(($passed / $total) * 100, 1) : null,
                'advice' => $this->quizAdvice($quiz, $total, $total > 0 ? round(($passed / $total) * 100, 1) : null),
            ];
        });

        // Course -> lesson -> quizzes. Quizzes with no lesson sit in a
        // "course-level" bucket at the end of their course.
        $courses = $rows
            ->groupBy(fn (array $row) => $row['quiz']->training_module_id)
            ->map(function ($quizRows) {
                $module = $quizRows->first()['quiz']->module;

                $byLesson = $quizRows
                    ->groupBy(fn (array $row) => $row['quiz']->lesson_id ?? 0)
                    ->map(fn ($group) => [
                        'lesson' => $group->first()['quiz']->lesson,
                        'rows' => $group->values(),
                    ])
                    ->sortBy(fn (array $group) => $group['lesson']?->order ?? PHP_INT_MAX)
                    ->values();

                return [
                    'module' => $module,
                    'lessons' => $byLesson,
                    'quizzes' => $quizRows->count(),
                    'attempts' => (int) $quizRows->sum('attempts'),
                    'questions' => (int) $quizRows->sum(fn (array $row) => $row['quiz']->questions_count),
                ];
            })
            ->sortBy(fn (array $course) => $course['module']->title ?? '')
            ->values();

        $allAttempts = (int) $rows->sum('attempts');
        $allPassed = (int) $rows->sum('passed');

        return view('quizzes.index', [
            'courses' => $courses,
            'search' => $search,
            'stats' => [
                'quizzes' => $rows->count(),
                'questions' => (int) $rows->sum(fn (array $row) => $row['quiz']->questions_count),
                'attempts' => $allAttempts,
                'pass_rate' => $allAttempts > 0 ? round(($allPassed / $allAttempts) * 100, 1) : 0,
            ],
        ]);
    }

    /**
     * One practical suggestion per quiz, from its own numbers. Deterministic
     * on purpose: the same data always gives the same advice.
     */
    private function quizAdvice(Quiz $quiz, int $attempts, ?float $passRate): ?array
    {
        if ($quiz->questions_count === 0) {
            return [
                'tone' => 'warning',
                'text' => __('No questions yet. A quiz without questions blocks the lesson it belongs to.'),
            ];
        }

        if ($quiz->lesson_id === null) {
            return [
                'tone' => 'tip',
                'text' => __('Not attached to a lesson, so learners may reach it late. Attach it to the lesson it tests.'),
            ];
        }

        if ($attempts === 0) {
            return [
                'tone' => 'tip',
                'text' => __('Nobody has attempted this yet. Check it sits after the lesson it tests, and that the course is published.'),
            ];
        }

        if ($passRate !== null && $passRate < 50) {
            return [
                'tone' => 'warning',
                'text' => __(':rate% of attempts pass. Read the hardest questions again and consider lowering the pass mark of :mark%.', [
                    'rate' => $passRate,
                    'mark' => $quiz->passing_score,
                ]),
            ];
        }

        if ($passRate !== null && $passRate < 75) {
            return [
                'tone' => 'tip',
                'text' => __('Borderline: :rate% pass. Add one more question on the topic learners get wrong.', ['rate' => $passRate]),
            ];
        }

        return [
            'tone' => 'good',
            'text' => __('Healthy: :rate% of :count attempts pass.', ['rate' => $passRate, 'count' => $attempts]),
        ];
    }

    public function create()
    {
        $user = request()->user();
        $modules = TrainingModule::query()
            ->when(! $user->hasRole('admin'), fn ($q) => $q->where('created_by', $user->id))
            ->orderBy('title')
            ->pluck('title', 'id');
        $selectedModule = request()->integer('module_id');
        if ($selectedModule) {
            abort_unless(ModuleAccess::canManage($user, TrainingModule::findOrFail($selectedModule)), 403);
        }
        $lessons = $selectedModule ? \App\Models\Lesson::where('training_module_id', $selectedModule)->orderBy('order')->get() : collect();

        return view('quizzes.create', compact('modules', 'selectedModule', 'lessons'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'training_module_id' => ['required', 'exists:training_modules,id'],
            'lesson_id' => ['nullable', 'exists:lessons,id'],
            'title' => ['required', 'string', 'max:255'],
            'passing_score' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        abort_unless(
            ModuleAccess::canManage($request->user(), TrainingModule::findOrFail($data['training_module_id'])),
            403
        );

        if (!empty($data['lesson_id']) && !\App\Models\Lesson::where('id', $data['lesson_id'])->where('training_module_id', $data['training_module_id'])->exists()) {
            return back()->withInput()->withErrors(['lesson_id' => 'Choose a lesson from the selected course.']);
        }

        $quiz = Quiz::create($data);

        return redirect()
            ->route('quizzes.edit', $quiz)
            ->with('status', 'Quiz created. Add questions below.');
    }

    public function edit(Quiz $quiz)
    {
        abort_unless(ModuleAccess::canManage(request()->user(), $quiz->module), 403);

        $quiz->load('questions.options', 'module');

        return view('quizzes.edit', compact('quiz'));
    }

    public function update(Request $request, Quiz $quiz)
    {
        abort_unless(ModuleAccess::canManage($request->user(), $quiz->module), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'passing_score' => ['required', 'integer', 'min:1', 'max:100'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:1', 'max:600'],
            'attempts_allowed' => ['nullable', 'integer', 'min:0', 'max:100'],
            'cooldown_minutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
        ]);

        $data['attempts_allowed'] = $data['attempts_allowed'] ?? 0;
        $data['cooldown_minutes'] = $data['cooldown_minutes'] ?? 0;
        $data['shuffle_questions'] = $request->boolean('shuffle_questions');
        $data['shuffle_options'] = $request->boolean('shuffle_options');

        $quiz->update($data);

        return redirect()
            ->route('quizzes.index')
            ->with('status', 'Quiz updated.');
    }

    public function destroy(Quiz $quiz)
    {
        abort_unless(ModuleAccess::canManage(request()->user(), $quiz->module), 403);

        $quiz->delete();

        return redirect()
            ->route('quizzes.index')
            ->with('status', 'Quiz removed.');
    }

    public function take(Quiz $quiz)
    {
        $quiz->load('questions.options');
        
        $user = auth()->user();
        
        // Only enrolled learners may sit a quiz. Instructors and admins are
        // excluded even when they can manage the module.
        if (! $user->hasRole('learner') || $user->hasRole('admin')) {
            return redirect()->route('modules.show', $quiz->module)
                ->with('error', 'Only enrolled learners can take quizzes.');
        }

        $assignment = \App\Models\AssignedModule::where('training_module_id', $quiz->training_module_id)
            ->where('user_id', $user->id)
            ->first();

        if (! $assignment) {
            return redirect()->route('modules.show', $quiz->module)
                ->with('error', 'You are not enrolled in this module or your enrollment is pending approval.');
        }

        if ($quiz->module->course_type === 'sequential' && !$quiz->lesson_id) {
            foreach ($quiz->module->lessons as $courseLesson) {
                $approved = \App\Models\LessonCompletion::where('user_id', $user->id)->where('lesson_id', $courseLesson->id)->where('status', 'approved')->exists();
                $passed = !$courseLesson->quizzes()->exists() || !$courseLesson->quizzes()->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $user->id)->where('status', 'passed'))->exists();
                if (!$approved || !$passed) return redirect()->route('modules.show', $quiz->module)->with('error', 'Complete every lesson and its quiz before taking the final course quiz.');
            }
        }

        if ($quiz->lesson_id && $quiz->module->course_type === 'sequential') {
            $lesson = $quiz->lesson;
            foreach ($quiz->module->lessons as $candidate) {
                if ($candidate->id === $lesson->id) break;
                $approved = \App\Models\LessonCompletion::where('user_id', $user->id)->where('lesson_id', $candidate->id)->where('status', 'approved')->exists();
                $passed = !$candidate->quizzes()->exists() || !$candidate->quizzes()->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $user->id)->where('status', 'passed'))->exists();
                if (!$approved || !$passed) return redirect()->route('modules.show', $quiz->module)->with('error', 'Complete and receive approval for the previous lesson first.');
            }
        }
        
        // Check if user has already passed this quiz
        // Get all user answers for this quiz
        $userAnswers = \App\Models\UserAnswer::where('user_id', $user->id)
            ->whereIn('question_id', $quiz->questions->pluck('id'))
            ->get();
            
        if ($userAnswers->isNotEmpty()) {
            // Calculate score
            $correctAnswers = 0;
            $totalQuestions = $quiz->questions->count();
            
            foreach ($userAnswers as $answer) {
                $question = $quiz->questions->find($answer->question_id);
                if ($question && $question->options->count() > 0) {
                     $correctOption = $question->options->where('is_correct', true)->first();
                     if ($correctOption && $answer->selected_option_id == $correctOption->id) {
                         $correctAnswers++;
                     }
                }
            }
            
            $score = $totalQuestions > 0 ? ($correctAnswers / $totalQuestions) * 100 : 0;
            
            if ($score >= $quiz->passing_score) {
                // Check for existing retake request
                $existingRequest = \App\Models\RetakeRequest::where('user_id', $user->id)
                    ->where('requestable_type', \App\Models\Quiz::class)
                    ->where('requestable_id', $quiz->id)
                    ->where('status', 'pending')
                    ->first();

                return view('retake_requests.locked', [
                    'type' => 'quiz',
                    'item' => $quiz,
                    'module' => $quiz->module,
                    'existingRequest' => $existingRequest
                ]);
            }
        }

        // R8: attempt cap, cooldown and the countdown all start here.
        $attempts = app(QuizAttemptService::class);

        if ($blocked = $attempts->blockReason($quiz, $user)) {
            return redirect()->route('modules.show', $quiz->module)->with('error', $blocked);
        }

        $attempt = $attempts->start($quiz, $user);
        $secondsRemaining = $attempts->secondsRemaining($attempt);

        // Order is presentation only; grading stays keyed on question/option ids.
        $quiz = $attempts->applyShuffle($quiz);

        return view('quizzes.take', compact('quiz', 'attempt', 'secondsRemaining'));
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $quiz->load('questions.options');

        // Same rule as take(): nobody writes quiz progress without an enrollment.
        $enrolled = \App\Models\AssignedModule::where('training_module_id', $quiz->training_module_id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if (! $request->user()->hasRole('learner') || $request->user()->hasRole('admin') || ! $enrolled) {
            return redirect()->route('modules.show', $quiz->module)
                ->with('error', 'Only enrolled learners can submit quizzes.');
        }

        if ($quiz->module->course_type === 'sequential' && !$this->quizIsUnlocked($quiz, $request->user()->id)) {
            return redirect()->route('modules.show', $quiz->module)->with('error', 'Complete the required lessons before taking this quiz.');
        }

        if ($quiz->questions->isEmpty()) {
            return redirect()
                ->route('quizzes.take', $quiz)
                ->with('status', 'This quiz does not have any questions yet.');
        }

        $validated = $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'integer', 'exists:question_options,id'],
            'text_answers' => ['nullable', 'array'],
            'text_answers.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $answers = $validated['answers'] ?? [];
        $textAnswers = $validated['text_answers'] ?? [];

        foreach ($quiz->questions as $question) {
            if ($question->options->count() > 0) {
                $selectedOptionId = isset($answers[$question->id]) ? (int) $answers[$question->id] : null;

                if ($selectedOptionId) {
                    $update = [
                        'selected_option_id' => $selectedOptionId,
                    ];
                    if (Schema::hasColumn('user_answers', 'text_answer')) {
                        $update['text_answer'] = null;
                    }
                    if (Schema::hasColumn('user_answers', 'is_graded')) {
                        $update['is_graded'] = true;
                    }

                    UserAnswer::updateOrCreate(
                        [
                            'user_id' => $request->user()->id,
                            'question_id' => $question->id,
                        ],
                        $update
                    );
                }
            } else {
                $text = $textAnswers[$question->id] ?? null;
                if ($text !== null) {
                    $update = [
                        'selected_option_id' => null,
                    ];
                    if (Schema::hasColumn('user_answers', 'text_answer')) {
                        $update['text_answer'] = $text;
                    }
                    if (Schema::hasColumn('user_answers', 'is_graded')) {
                        $update['is_graded'] = false;
                    }
                    if (Schema::hasColumn('user_answers', 'points_awarded')) {
                        $update['points_awarded'] = 0;
                    }

                    UserAnswer::updateOrCreate(
                        [
                            'user_id' => $request->user()->id,
                            'question_id' => $question->id,
                        ],
                        $update
                    );
                }
            }
        }

        $attemptService = app(QuizAttemptService::class);
        $evaluation = $attemptService->evaluateScore($quiz, $request->user());

        // Close the sitting that take() opened (for MCQ, mixed, and written-only quizzes).
        $attempt = $attemptService->openAttempt($quiz, $request->user())
            ?? $attemptService->start($quiz, $request->user());

        $attempt = $attemptService->finish(
            $attempt,
            $evaluation['percentage'],
            $evaluation['passed'],
            $evaluation['pending_grading_points'] > 0
        );

        $module = $quiz->module;
        app(\App\Services\ProgressService::class)
            ->recalculate($request->user()->id, $module->id);

        app(\App\Services\NotificationService::class)->quizAttempted($attempt);

        return view('quizzes.result', [
            'quiz' => $quiz,
            'percentage' => $evaluation['percentage'],
            'passed' => $evaluation['passed'],
            'pendingGradingPoints' => $evaluation['pending_grading_points'],
        ]);
    }

    public function results(Quiz $quiz)
    {
        $quiz->load('questions.options');
        $userAnswers = \App\Models\UserAnswer::where('user_id', auth()->id())
            ->whereIn('question_id', $quiz->questions->pluck('id'))
            ->get()
            ->keyBy('question_id');

        return view('quizzes.results', [
            'quiz' => $quiz,
            'userAnswers' => $userAnswers,
        ]);
    }

    private function quizIsUnlocked(Quiz $quiz, int $userId): bool
    {
        $lessons = $quiz->module->lessons;
        if (!$quiz->lesson_id) {
            foreach ($lessons as $lesson) {
                $approved = \App\Models\LessonCompletion::where('user_id', $userId)->where('lesson_id', $lesson->id)->where('status', 'approved')->exists();
                $passed = !$lesson->quizzes()->exists() || !$lesson->quizzes()->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $userId)->where('status', 'passed'))->exists();
                if (!$approved || !$passed) return false;
            }
            return true;
        }

        foreach ($lessons as $lesson) {
            if ($lesson->id === $quiz->lesson_id) return true;
            $approved = \App\Models\LessonCompletion::where('user_id', $userId)->where('lesson_id', $lesson->id)->where('status', 'approved')->exists();
            $passed = !$lesson->quizzes()->exists() || !$lesson->quizzes()->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $userId)->where('status', 'passed'))->exists();
            if (!$approved || !$passed) return false;
        }
        return false;
    }
}
