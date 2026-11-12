<?php

namespace App\Http\Controllers;

use App\Models\AssignedModule;
use App\Models\ModuleProgress;
use App\Models\TrainingModule;
use App\Models\User;
use App\Services\PrerequisiteService;
use App\Support\ModuleAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:assign modules');
        $this->middleware(function ($request, $next) {
            abort_if($request->user()->hasRole('admin'), 403, 'Administrators cannot assign learner courses.');

            return $next($request);
        });
    }

    public function index(TrainingModule $module)
    {
        $this->authorizeModuleAssignment($module);

        $assignedIds = AssignedModule::where('training_module_id', $module->id)->pluck('user_id');
        $learners = User::role('learner')
            ->when($assignedIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $assignedIds))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $assignments = AssignedModule::where('training_module_id', $module->id)
            ->with('user')
            ->latest()
            ->get();

        $learnerIds = $assignments->pluck('user_id');
        $progressByLearner = ModuleProgress::where('training_module_id', $module->id)
            ->whereIn('user_id', $learnerIds)
            ->get()
            ->keyBy('user_id');

        $quizIds = $module->quizzes()->pluck('quizzes.id');
        $performanceByLearner = collect();
        if ($learnerIds->isNotEmpty() && $quizIds->isNotEmpty()) {
            $bestScores = DB::table('quiz_attempts')
                ->whereIn('user_id', $learnerIds)
                ->whereIn('quiz_id', $quizIds)
                ->select('user_id', 'quiz_id')
                ->selectRaw('MAX(score) as best_score')
                ->groupBy('user_id', 'quiz_id')
                ->get();
            $performanceByLearner = $bestScores
                ->groupBy('user_id')
                ->map(fn ($scores) => round((float) $scores->avg('best_score'), 1));
        }

        foreach ($assignments as $assignment) {
            $assignment->setAttribute('learning_progress', $progressByLearner->get($assignment->user_id));
            $assignment->setAttribute('performance_score', $performanceByLearner->get($assignment->user_id));
        }

        $progressValues = $assignments->map(fn ($assignment) => (float) ($assignment->learning_progress?->percentage ?? 0));
        $overview = [
            'total' => $assignments->count(),
            'completed' => $assignments->filter(fn ($assignment) => $assignment->status === 'completed' || ($assignment->learning_progress?->percentage ?? 0) >= 100)->count(),
            'in_progress' => $assignments->filter(fn ($assignment) => ($assignment->learning_progress?->percentage ?? 0) > 0 && ($assignment->learning_progress?->percentage ?? 0) < 100)->count(),
            'average_progress' => $progressValues->isNotEmpty() ? round((float) $progressValues->avg(), 1) : 0,
        ];

        return view('assignments.index', [
            'module' => $module,
            'users' => $learners,
            'assignments' => $assignments,
            'overview' => $overview,
        ]);
    }

    /**
     * Every learner enrolled in the courses this instructor manages, grouped
     * by course. This is the "who is in what" view; the per-course screen
     * (index) stays the place where you add more learners.
     */
    public function overview(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->get('q'));

        $moduleIds = app(\App\Services\InstructorInsightsService::class)->managedModuleIds($user);

        $modules = TrainingModule::query()
            ->whereIn('id', $moduleIds)
            ->with('category')
            ->withCount(['assignments', 'lessons'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($matching) use ($search) {
                    $matching->where('title', 'like', "%{$search}%")
                        ->orWhereHas('assignments.user', function ($learner) use ($search) {
                            $learner->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('title')
            ->get();

        $assignments = AssignedModule::with(['user.department', 'assigner'])
            ->whereIn('training_module_id', $modules->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('training_module_id');

        $progress = ModuleProgress::query()
            ->whereIn('training_module_id', $modules->pluck('id'))
            ->get()
            ->keyBy(fn (ModuleProgress $row) => $row->training_module_id . '-' . $row->user_id);

        $today = now()->startOfDay();

        $courses = $modules->map(function (TrainingModule $module) use ($assignments, $progress, $today) {
            $rows = $assignments->get($module->id, collect())->map(function (AssignedModule $assignment) use ($module, $progress, $today) {
                $row = $progress->get($module->id . '-' . $assignment->user_id);
                $percentage = (float) ($row->percentage ?? 0);

                $state = match (true) {
                    $percentage >= 100 || $assignment->status === 'completed' => 'completed',
                    $percentage > 0 => 'in_progress',
                    default => 'not_started',
                };

                $overdue = $state !== 'completed'
                    && $assignment->due_date
                    && $assignment->due_date->copy()->startOfDay()->lt($today);

                return [
                    'assignment' => $assignment,
                    'user' => $assignment->user,
                    'percentage' => $percentage,
                    'state' => $overdue ? 'overdue' : $state,
                    'last_accessed_at' => $row?->last_accessed_at,
                ];
            })->sortByDesc(fn (array $row) => $row['percentage'])->values();

            return [
                'module' => $module,
                'learners' => $rows,
                'stats' => [
                    'total' => $rows->count(),
                    'completed' => $rows->where('state', 'completed')->count(),
                    'in_progress' => $rows->where('state', 'in_progress')->count(),
                    'not_started' => $rows->where('state', 'not_started')->count(),
                    'overdue' => $rows->where('state', 'overdue')->count(),
                    'average' => $rows->isNotEmpty() ? round((float) $rows->avg('percentage'), 1) : 0.0,
                ],
            ];
        })->filter(fn (array $course) => $course['learners']->isNotEmpty() || $search !== '')->values();

        $allRows = $courses->flatMap(fn (array $course) => $course['learners']);

        return view('assignments.overview', [
            'courses' => $courses,
            'search' => $search,
            'summary' => [
                'courses' => $courses->count(),
                'learners' => $allRows->pluck('assignment.user_id')->unique()->count(),
                'enrolments' => $allRows->count(),
                'completed' => $allRows->where('state', 'completed')->count(),
                'overdue' => $allRows->where('state', 'overdue')->count(),
                'average' => $allRows->isNotEmpty() ? round((float) $allRows->avg('percentage'), 1) : 0.0,
            ],
        ]);
    }

    public function assign(Request $request, TrainingModule $module)
    {
        $this->authorizeModuleAssignment($module);

        $data = $request->validate([
            'user_ids' => ['required_without:user_id', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'user_id' => ['required_without:user_ids', 'nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'override_prerequisites' => ['nullable', 'boolean'],
        ]);

        $learnerIds = collect($data['user_ids'] ?? [$data['user_id'] ?? null])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $learners = User::role('learner')->whereIn('id', $learnerIds)->get()->keyBy('id');

        if ($learners->count() !== $learnerIds->count()) {
            throw ValidationException::withMessages(['user_ids' => 'Select only valid learner accounts.']);
        }

        $prerequisites = app(PrerequisiteService::class);
        $override = (bool) ($data['override_prerequisites'] ?? false);
        $blockedLearners = $learners->mapWithKeys(function (User $learner) use ($prerequisites, $module) {
            $missing = $prerequisites->missingFor($learner, $module);

            return $missing->isEmpty() ? [] : [$learner->id => ['learner' => $learner, 'missing' => $missing]];
        });

        if ($blockedLearners->isNotEmpty() && ! $override) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $blockedLearners->pluck('learner.name')->implode(', ')
                    . ' cannot be enrolled until the prerequisites are complete. Tick "Override prerequisites" to enrol anyway.');
        }

        $newCount = 0;
        foreach ($learners as $learner) {
            $assignment = AssignedModule::firstOrCreate(
                ['training_module_id' => $module->id, 'user_id' => $learner->id],
                [
                    'assigned_by' => $request->user()->id,
                    'due_date' => $data['due_date'] ?? null,
                    'status' => 'assigned',
                ]
            );

            if (! $assignment->wasRecentlyCreated) {
                continue;
            }

            $newCount++;
            app(\App\Services\ProgressService::class)->recalculate($assignment->user_id, $module->id);
            app(\App\Services\NotificationService::class)->enrollmentDecided($module, $assignment->user, true, $assignment);
        }

        $message = $newCount === 1
            ? 'Module assigned to 1 learner.'
            : "Module assigned to {$newCount} learners.";

        if ($blockedLearners->isNotEmpty() && $override) {
            $missing = $blockedLearners->flatMap(fn ($entry) => $entry['missing'])->unique('id');
            $message .= ' Prerequisite override applied: ' . $missing->pluck('title')->implode(', ') . ' not completed.';
        }

        if ($newCount === 0) {
            $message = 'All selected learners are already assigned to this course.';
        }

        return redirect()
            ->route('modules.assign.index', $module)
            ->with('status', $message);
    }
    /**
     * Show evaluation/results for a module
     */
    public function evaluations(TrainingModule $module)
    {
        $assignments = \App\Models\AssignedModule::where('training_module_id', $module->id)
            ->with(['user', 'module'])
            ->get();

        $results = [];
        foreach ($assignments as $assignment) {
            $progress = \App\Models\ModuleProgress::where('training_module_id', $module->id)
                ->where('user_id', $assignment->user_id)
                ->first();

            $quizResults = \App\Models\UserAnswer::whereHas('question.quiz', function ($query) use ($module) {
                $query->where('training_module_id', $module->id);
            })
            ->where('user_id', $assignment->user_id)
            ->with(['question.quiz', 'selectedOption'])
            ->get()
            ->groupBy('question.quiz_id');

            $results[] = [
                'assignment' => $assignment,
                'progress' => $progress,
                'quiz_results' => $quizResults,
            ];
        }

        return view('assignments.evaluations', [
            'module' => $module,
            'results' => $results,
        ]);
    }

    /**
     * Show detailed evaluation for a specific user
     */
    public function userEvaluation(TrainingModule $module, User $user)
    {
        $assignment = \App\Models\AssignedModule::where('training_module_id', $module->id)
            ->where('user_id', $user->id)
            ->with('user')
            ->firstOrFail();

        $progress = \App\Models\ModuleProgress::where('training_module_id', $module->id)
            ->where('user_id', $user->id)
            ->first();

        $quizzes = $module->quizzes()->with(['questions.options'])->get();
        
        $quizResults = [];
        foreach ($quizzes as $quiz) {
            $userAnswers = \App\Models\UserAnswer::where('user_id', $user->id)
                ->whereHas('question', function ($query) use ($quiz) {
                    $query->where('quiz_id', $quiz->id);
                })
                ->with(['question', 'selectedOption'])
                ->get();

            $correctAnswers = 0;
            $totalQuestions = $quiz->questions()->count();
            
            foreach ($userAnswers as $answer) {
                $correctOption = $answer->question->options()->where('is_correct', true)->first();
                if ($correctOption && $answer->selected_option_id == $correctOption->id) {
                    $correctAnswers++;
                }
            }

            $score = $totalQuestions > 0 ? ($correctAnswers / $totalQuestions) * 100 : 0;
            $passed = $score >= $quiz->passing_score;

            $quizResults[] = [
                'quiz' => $quiz,
                'user_answers' => $userAnswers,
                'correct_answers' => $correctAnswers,
                'total_questions' => $totalQuestions,
                'score' => $score,
                'passed' => $passed,
            ];
        }

        return view('assignments.user-evaluation', [
            'module' => $module,
            'user' => $user,
            'assignment' => $assignment,
            'progress' => $progress,
            'quizResults' => $quizResults,
        ]);
    }

    private function authorizeModuleAssignment(TrainingModule $module): void
    {
        abort_unless(ModuleAccess::canAssignLearners(request()->user(), $module), 403);
    }

    /**
     * Manually mark an assignment as completed.
     */
    public function complete(Request $request, TrainingModule $module, User $user)
    {
        $this->authorizeModuleAssignment($module);

        $assignment = \App\Models\AssignedModule::where('training_module_id', $module->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $assignment->update(['status' => 'completed']);

        // Optional: Send notification to learner that their module is marked complete?
        // For now, just redirect back.

        return redirect()->back()->with('status', 'Module marked as completed.');
    }
}
