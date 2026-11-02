<?php

namespace App\Http\Controllers;

use App\Models\AssignedModule;
use App\Models\ModuleProgress;
use App\Models\TrainingModule;
use App\Models\User;
use App\Services\PrerequisiteService;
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

    public function assign(Request $request, TrainingModule $module)
    {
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
            app(\App\Services\WorkflowNotificationService::class)->send($assignment->user, new \App\Notifications\WorkflowNotification(
                type: 'enrollment',
                message: "You were enrolled in '{$module->title}'.",
                url: route('modules.show', $module),
            ));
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

    /**
     * Manually mark an assignment as completed.
     */
    public function complete(Request $request, TrainingModule $module, User $user)
    {
        $assignment = \App\Models\AssignedModule::where('training_module_id', $module->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $assignment->update(['status' => 'completed']);

        // Optional: Send notification to learner that their module is marked complete?
        // For now, just redirect back.

        return redirect()->back()->with('status', 'Module marked as completed.');
    }
}
