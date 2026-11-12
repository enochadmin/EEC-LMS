<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AssignedModule;
use App\Models\Certificate;
use App\Models\Department;
use App\Models\EnrollmentRequest;
use App\Models\KnowledgeFile;
use App\Models\LearningTimeLog;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\ModuleProgress;
use App\Models\QuizAttempt;
use App\Models\Quiz;
use App\Models\TrainingModule;
use App\Models\User;
use App\Models\UserAnswer;
use App\Models\ModuleCompletionApproval;
use App\Models\RetakeRequest;
use App\Services\DashboardAnalyticsService;
use App\Services\InstructorInsightsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Pagination\LengthAwarePaginator;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();

        if ($user->hasRole('admin')) {
            return $this->adminDashboard();
        }

        $isRealAdmin = $user->hasRole('admin');
        $isInstructor = $user->hasAnyRole(['instructor', 'instructor_manager']);

        $managedAssignments = collect();
        $managedModuleIds = collect();
        $managedLearnerIds = collect();
        $instructorInsights = null;

        if ($isInstructor && !$isRealAdmin) {
            $insights = app(InstructorInsightsService::class);

            $managedAssignments = AssignedModule::where('assigned_by', $user->id)
                ->get(['id', 'training_module_id', 'user_id']);

            // A course belongs to an instructor when they created it, advise it,
            // or enrolled learners into it — not only when they pressed "assign".
            $managedModuleIds = collect($insights->managedModuleIds($user));

            $managedLearnerIds = AssignedModule::whereIn('training_module_id', $managedModuleIds->all())
                ->pluck('user_id')
                ->unique()
                ->values();
        }
        $departmentData = ($departmentData ?? collect())->values();

        $learnerModuleIds = $user->assignedModules()->pluck('training_module_id')->unique();

        // Instructors see their teaching dashboard as soon as they own a course,
        // even before anyone is enrolled in it.
        $showReports = $isRealAdmin || ($isInstructor && $managedModuleIds->isNotEmpty());

        $managedModuleIdArray = $managedModuleIds->all();
        $managedLearnerIdArray = $managedLearnerIds->all();
        $learnerModuleIdArray = $learnerModuleIds->all();

        // Role-aware Statistics
        if ($isRealAdmin) {
            $stats = [
                'total_modules' => TrainingModule::count(),
                'published_modules' => TrainingModule::where('status', 'published')->count(),
                'total_lessons' => Lesson::count(),
                'total_quizzes' => Quiz::count(),
                'total_questions' => \App\Models\Question::count(),
                'total_knowledge_files' => KnowledgeFile::count(),
                'total_users' => User::count(),
                'total_assignments' => AssignedModule::count(),
                'total_certificates' => Certificate::whereHas('user', fn ($query) => $query->role('learner'))->count(),
            ];
        } elseif ($showReports && $isInstructor) {
            $stats = [
                'total_modules' => TrainingModule::whereIn('id', $managedModuleIdArray)->count(),
                'published_modules' => TrainingModule::whereIn('id', $managedModuleIdArray)->where('status', 'published')->count(),
                'total_lessons' => Lesson::whereIn('training_module_id', $managedModuleIdArray)->count(),
                'total_quizzes' => Quiz::whereIn('training_module_id', $managedModuleIdArray)->count(),
                'total_questions' => \App\Models\Question::whereHas('quiz', function ($query) use ($managedModuleIdArray) {
                    $query->whereIn('training_module_id', $managedModuleIdArray);
                })->count(),
                'total_knowledge_files' => KnowledgeFile::where('uploaded_by', $user->id)->count(),
                'total_users' => count($managedLearnerIdArray),
                'total_assignments' => $managedAssignments->count(),
                'total_certificates' => Certificate::whereIn('user_id', $managedLearnerIdArray)
                    ->whereIn('training_module_id', $managedModuleIdArray)
                    ->count(),
            ];
        } else {
            $stats = [
                'total_modules' => count($learnerModuleIdArray),
                'published_modules' => TrainingModule::whereIn('id', $learnerModuleIdArray)->where('status', 'published')->count(),
                'total_lessons' => Lesson::whereIn('training_module_id', $learnerModuleIdArray)->count(),
                'total_quizzes' => Quiz::whereIn('training_module_id', $learnerModuleIdArray)->count(),
                'total_questions' => \App\Models\Question::whereHas('quiz', function ($query) use ($learnerModuleIdArray) {
                    $query->whereIn('training_module_id', $learnerModuleIdArray);
                })->count(),
                'total_knowledge_files' => KnowledgeFile::where('uploaded_by', $user->id)->count(),
                'total_users' => 1,
                'total_assignments' => $user->assignedModules()->count(),
                'total_certificates' => $user->certificates()->count(),
            ];
        }

        // User-specific statistics (for learners)
        $userStats = [];
        // Show learner stats if they are NOT showing reports (pure learner) 
        // OR if they are an instructor who also wants to see their own progress?
        // For now, let's keep the existing logic: if not admin/instructor, show user stats.
        // But wait, an instructor might want to see their own learning too.
        // The previous logic was: if (!$isAdmin) { ... }
        // Let's stick to: if (!$showReports) { ... } or maybe separate them.
        // The user said "if he is not enrolled... he dont need to see reports".
        // This implies if he IS enrolled (as learner?), he sees learner stats?
        // Let's keep it simple: If showReports is false, show userStats.
        
        if (!$showReports) {
            $userStats = [
                'my_assignments' => $user->assignedModules()->count(),
                'completed_modules' => $user->progress()->where('percentage', 100)->count(),
                'in_progress_modules' => $user->progress()->where('percentage', '<', 100)->where('percentage', '>', 0)->count(),
                'my_certificates' => $user->certificates()->count(),
                'quizzes_taken' => UserAnswer::where('user_id', $user->id)
                    ->distinct('question_id')
                    ->join('questions', 'user_answers.question_id', '=', 'questions.id')
                    ->distinct('questions.quiz_id')
                    ->count(),
            ];
        }

        // Admin/Instructor Statistics
        $adminStats = [];
        if ($showReports) {
            if ($isRealAdmin) {
                $adminStats['users_assigned_to_modules'] = AssignedModule::distinct('user_id')->count('user_id');

                $adminStats['users_per_module'] = TrainingModule::withCount('assignments')
                    ->get()
                    ->map(function ($module) {
                        return [
                            'module_id' => $module->id,
                            'module' => $module->title,
                            'users_count' => $module->assignments_count,
                        ];
                    })
                    ->sortByDesc('users_count')
                    ->take(10)
                    ->values();

                $adminStats['certified_users'] = Certificate::whereHas('user', fn ($query) => $query->role('learner'))
                    ->distinct('user_id')->count('user_id');
                $adminStats['total_questions_answered'] = UserAnswer::count();

                $adminStats['quizzes_completed'] = DB::table('user_answers')
                    ->join('questions', 'user_answers.question_id', '=', 'questions.id')
                    ->join('quizzes', 'questions.quiz_id', '=', 'quizzes.id')
                    ->select('quizzes.id', 'quizzes.title', DB::raw('COUNT(DISTINCT user_answers.user_id) as completed_count'))
                    ->groupBy('quizzes.id', 'quizzes.title')
                    ->orderByDesc('completed_count')
                    ->take(10)
                    ->get();

                $adminStats['module_completions'] = ModuleProgress::query()
                    ->enrolledOnly()
                    ->completed()
                    ->select('training_module_id', DB::raw('COUNT(*) as completion_count'))
                    ->groupBy('training_module_id')
                    ->get()
                    ->map(function ($progress) {
                        $module = TrainingModule::find($progress->training_module_id);
                        return [
                            'module_id' => $progress->training_module_id,
                            'module' => $module->title ?? 'Unknown',
                            'completions' => $progress->completion_count,
                        ];
                    })
                    ->sortByDesc('completions')
                    ->take(10)
                    ->values();

                $adminStats['recent_assignments'] = AssignedModule::with(['user', 'module'])
                    ->latest()
                    ->take(10)
                    ->get();

                $adminStats['recent_certificates'] = Certificate::with(['user', 'module'])
                    ->whereHas('user', fn ($query) => $query->role('learner'))
                    ->latest()
                    ->take(10)
                    ->get();

                $adminStats['users_by_role'] = DB::table('model_has_roles')
                    ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                    ->select('roles.name as role', DB::raw('COUNT(*) as count'))
                    ->groupBy('roles.name')
                    ->get()
                    ->map(function ($stat) {
                        return [
                            'role' => $stat->role,
                            'count' => $stat->count,
                        ];
                    })
                    ->values();

                $adminStats['module_progress_overview'] = ModuleProgress::query()
                    ->enrolledOnly()
                    ->select(
                        DB::raw('AVG(percentage) as avg_progress'),
                        DB::raw('COUNT(CASE WHEN percentage = 100 THEN 1 END) as completed'),
                        DB::raw('COUNT(CASE WHEN percentage > 0 AND percentage < 100 THEN 1 END) as in_progress'),
                        DB::raw('COUNT(CASE WHEN percentage = 0 THEN 1 END) as not_started')
                    )
                    ->first();

                $adminStats['top_modules'] = TrainingModule::withCount(['assignments', 'lessons', 'quizzes'])
                    ->with(['category'])
                    ->get()
                    ->map(function ($module) {
                        $completions = ModuleProgress::where('training_module_id', $module->id)
                            ->enrolledOnly()
                            ->completed()
                            ->count();
                        $assignments = $module->assignments_count;
                        $completion_rate = $assignments > 0 ? min(100, ($completions / $assignments) * 100) : 0;

                        return [
                            'module_id' => $module->id,
                            'title' => $module->title,
                            'category' => $module->category->name ?? 'Uncategorized',
                            'assignments' => $assignments,
                            'completions' => $completions,
                            'completion_rate' => round($completion_rate, 1),
                            'lessons_count' => $module->lessons_count,
                            'quizzes_count' => $module->quizzes_count,
                            'status' => $module->status,
                        ];
                    })
                    ->sortByDesc('completion_rate')
                    ->take(10)
                    ->values();
            } else {
                $adminStats['users_assigned_to_modules'] = count($managedLearnerIdArray);

                $adminStats['users_per_module'] = TrainingModule::whereIn('id', $managedModuleIdArray)
                    ->withCount([
                        'assignments as instructor_assignments_count' => function ($query) use ($user) {
                            $query->where('assigned_by', $user->id);
                        },
                    ])
                    ->get()
                    ->map(function ($module) {
                        return [
                            'module_id' => $module->id,
                            'module' => $module->title,
                            'users_count' => $module->instructor_assignments_count,
                        ];
                    })
                    ->sortByDesc('users_count')
                    ->take(10)
                    ->values();

                $adminStats['certified_users'] = Certificate::whereIn('user_id', $managedLearnerIdArray)
                    ->whereIn('training_module_id', $managedModuleIdArray)
                    ->distinct('user_id')
                    ->count('user_id');

                $adminStats['total_questions_answered'] = UserAnswer::whereIn('user_id', $managedLearnerIdArray)->count();

                $adminStats['quizzes_completed'] = DB::table('user_answers')
                    ->join('questions', 'user_answers.question_id', '=', 'questions.id')
                    ->join('quizzes', 'questions.quiz_id', '=', 'quizzes.id')
                    ->whereIn('user_answers.user_id', $managedLearnerIdArray)
                    ->whereIn('quizzes.training_module_id', $managedModuleIdArray)
                    ->select('quizzes.id', 'quizzes.title', DB::raw('COUNT(DISTINCT user_answers.user_id) as completed_count'))
                    ->groupBy('quizzes.id', 'quizzes.title')
                    ->orderByDesc('completed_count')
                    ->take(10)
                    ->get();

                $adminStats['module_completions'] = ModuleProgress::query()
                    ->enrolledOnly()
                    ->completed()
                    ->whereIn('training_module_id', $managedModuleIdArray)
                    ->whereIn('user_id', $managedLearnerIdArray)
                    ->select('training_module_id', DB::raw('COUNT(*) as completion_count'))
                    ->groupBy('training_module_id')
                    ->get()
                    ->map(function ($progress) {
                        $module = TrainingModule::find($progress->training_module_id);
                        return [
                            'module_id' => $progress->training_module_id,
                            'module' => $module->title ?? 'Unknown',
                            'completions' => $progress->completion_count,
                        ];
                    })
                    ->sortByDesc('completions')
                    ->take(10)
                    ->values();

                $adminStats['recent_assignments'] = AssignedModule::with(['user', 'module'])
                    ->where('assigned_by', $user->id)
                    ->latest()
                    ->take(10)
                    ->get();

                // Instructors only ever see the certificates they signed off,
                // never the institute-wide list.
                $adminStats['recent_certificates'] = Certificate::with(['user', 'module'])
                    ->where('issued_by', $user->id)
                    ->latest('issued_at')
                    ->take(10)
                    ->get();

                $adminStats['users_by_role'] = DB::table('model_has_roles')
                    ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                    ->whereIn('model_has_roles.model_id', $managedLearnerIdArray)
                    ->select('roles.name as role', DB::raw('COUNT(*) as count'))
                    ->groupBy('roles.name')
                    ->get()
                    ->map(function ($stat) {
                        return [
                            'role' => $stat->role,
                            'count' => $stat->count,
                        ];
                    })
                    ->values();

                $adminStats['module_progress_overview'] = ModuleProgress::whereIn('training_module_id', $managedModuleIdArray)
                    ->whereIn('user_id', $managedLearnerIdArray)
                    ->select(
                        DB::raw('AVG(percentage) as avg_progress'),
                        DB::raw('COUNT(CASE WHEN percentage = 100 THEN 1 END) as completed'),
                        DB::raw('COUNT(CASE WHEN percentage > 0 AND percentage < 100 THEN 1 END) as in_progress'),
                        DB::raw('COUNT(CASE WHEN percentage = 0 THEN 1 END) as not_started')
                    )
                    ->first();

                $adminStats['top_modules'] = TrainingModule::whereIn('id', $managedModuleIdArray)
                    ->with(['category'])
                    ->withCount([
                        'lessons',
                        'quizzes',
                        'assignments as instructor_assignments_count' => function ($query) use ($user) {
                            $query->where('assigned_by', $user->id);
                        },
                    ])
                    ->get()
                    ->map(function ($module) use ($managedLearnerIdArray) {
                        $completions = ModuleProgress::where('training_module_id', $module->id)
                            ->whereIn('user_id', $managedLearnerIdArray)
                            ->enrolledOnly()
                            ->completed()
                            ->count();
                        $assignments = $module->instructor_assignments_count;
                        $completion_rate = $assignments > 0 ? min(100, ($completions / $assignments) * 100) : 0;

                        return [
                            'module_id' => $module->id,
                            'title' => $module->title,
                            'category' => $module->category->name ?? 'Uncategorized',
                            'assignments' => $assignments,
                            'completions' => $completions,
                            'completion_rate' => round($completion_rate, 1),
                            'lessons_count' => $module->lessons_count,
                            'quizzes_count' => $module->quizzes_count,
                            'status' => $module->status,
                        ];
                    })
                    ->sortByDesc('completion_rate')
                    ->take(10)
                    ->values();
            }
        }

        // Recent modules tailored per role
        if ($isRealAdmin) {
            $recentModules = TrainingModule::with(['category', 'creator'])
                ->withCount(['lessons', 'quizzes', 'assignments'])
                ->latest()
                ->take(5)
                ->get();
        } elseif ($showReports && $isInstructor) {
            $recentModules = TrainingModule::whereIn('id', $managedModuleIdArray)
                ->with(['category', 'creator'])
                ->withCount([
                    'lessons',
                    'quizzes',
                    'assignments as assignments_count' => function ($query) use ($user) {
                        $query->where('assigned_by', $user->id);
                    },
                ])
                ->latest()
                ->take(5)
                ->get();
        } else {
            $recentModules = TrainingModule::whereIn('id', $learnerModuleIdArray)
                ->with(['category', 'creator'])
                ->withCount(['lessons', 'quizzes'])
                ->latest()
                ->take(5)
                ->get();
        }

        // Recent knowledge files
        if ($isRealAdmin) {
            $recentKnowledge = KnowledgeFile::with('uploader')
                ->latest()
                ->take(5)
                ->get();
        } else {
            $recentKnowledge = KnowledgeFile::with('uploader')
                ->where('uploaded_by', $user->id)
                ->latest()
                ->take(5)
                ->get();
        }

        // User's assignments
        $assignments = $user->assignedModules()
            ->with('module')
            ->latest()
            ->take(5)
            ->get();

        // User's certificates
        $certificates = $user->certificates()
            ->with('module')
            ->latest()
            ->take(5)
            ->get();

        // User's progress
        $userProgress = $user->progress()
            ->with('module')
            ->orderBy('percentage', 'desc')
            ->take(5)
            ->get();
        // Chart Data (Quiz Attempts)
        if ($isRealAdmin) {
            $relevantQuizIds = Quiz::pluck('id');
            $attempts = \App\Models\QuizAttempt::whereHas('user', function ($query) {
                $query->role('learner');
            })->whereNotNull('submitted_at')->whereIn('quiz_id', $relevantQuizIds)->get();
        } elseif ($showReports && $isInstructor) {
            $relevantQuizIds = Quiz::whereIn('training_module_id', $managedModuleIdArray)->pluck('id');
            $attempts = \App\Models\QuizAttempt::whereIn('user_id', $managedLearnerIdArray)
                ->whereNotNull('submitted_at')
                ->whereIn('quiz_id', $relevantQuizIds)
                ->get();
        } else {
            $relevantQuizIds = Quiz::whereIn('training_module_id', $learnerModuleIdArray)->pluck('id');
            $attempts = \App\Models\QuizAttempt::where('user_id', $user->id)
                ->whereNotNull('submitted_at')
                ->whereIn('quiz_id', $relevantQuizIds)
                ->get();
        }

        $passedCount = $attempts->where('status', 'passed')->count();
        $failedCount = $attempts->where('status', 'failed')->count();
        $totalAttempts = $attempts->count();
        
        $takenQuizIds = $attempts->pluck('quiz_id')->unique();
        $notStartedCount = max($relevantQuizIds->count() - $takenQuizIds->count(), 0);

        $chartData = [
            'taken' => $totalAttempts,
            'passed' => $passedCount,
            'failed' => $failedCount,
            'not_started' => $notStartedCount, 
        ];

        // Enrollment Chart Data (for bar chart)
        // Show modules, categories, and lessons enrolled by users
        if ($isRealAdmin) {
            $enrollmentData = [
                'modules' => AssignedModule::whereHas('user', function ($q) {
                    $q->role('learner');
                })->distinct('training_module_id')->count('training_module_id'),
                'categories' => \App\Models\Category::whereHas('modules.assignments.user', function ($q) {
                    $q->role('learner');
                })->count(),
                'lessons' => \App\Models\LessonCompletion::whereHas('user', function ($q) {
                    $q->role('learner');
                })->distinct('lesson_id')->count('lesson_id'),
            ];
        } elseif ($showReports && $isInstructor) {
            $enrollmentData = [
                'modules' => count($managedModuleIdArray),
                'categories' => \App\Models\Category::whereHas('modules', function ($q) use ($managedModuleIdArray) {
                    $q->whereIn('id', $managedModuleIdArray);
                })->count(),
                'lessons' => \App\Models\LessonCompletion::whereIn('user_id', $managedLearnerIdArray)
                    ->whereIn('training_module_id', $managedModuleIdArray)
                    ->where('status', 'approved')
                    ->distinct('lesson_id')
                    ->count('lesson_id'),
            ];
        } else {
            $enrollmentData = [
                'modules' => $user->assignedModules()->count(),
                'categories' => \App\Models\Category::whereHas('modules.assignments', function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                })->count(),
                'lessons' => \App\Models\LessonCompletion::where('user_id', $user->id)
                    ->where('status', 'approved')
                    ->distinct('lesson_id')
                    ->count('lesson_id'),
            ];
        }

        // Department Chart Data (users per department)
        if ($isRealAdmin) {
            $departmentData = \App\Models\Department::withCount(['users' => function ($q) {
                $q->role('learner');
            }])->get()->map(function ($dept) {
                return [
                    'name' => $dept->name,
                    'count' => $dept->users_count,
                ];
            });
        } elseif ($showReports && $isInstructor) {
            if (empty($managedLearnerIdArray)) {
                $departmentData = collect();
            } else {
                $departmentData = \App\Models\Department::whereHas('users', function ($q) use ($managedLearnerIdArray) {
                    $q->whereIn('users.id', $managedLearnerIdArray);
                })->withCount(['users as learners_count' => function ($q) use ($managedLearnerIdArray) {
                    $q->whereIn('users.id', $managedLearnerIdArray);
                }])->get()->map(function ($dept) {
                    return [
                        'name' => $dept->name,
                        'count' => $dept->learners_count,
                    ];
                });
            }
        } else {
            $departmentData = collect([
                [
                    'name' => $user->department->name ?? 'Unassigned',
                    'count' => 1,
                ],
            ]);
        }

        // Top learners by quiz score (month & quarter)
        $topLearnersMonth = collect();
        $topLearnersQuarter = collect();

        if ($isRealAdmin || ($showReports && $isInstructor)) {
            $baseQuizAttemptQuery = QuizAttempt::with(['user', 'quiz.module'])->whereNotNull('submitted_at');

            if ($isRealAdmin) {
                $learnerFilter = function ($q) {
                    $q->role('learner');
                };
            } else {
                $managedLearnerIdArray = $managedLearnerIds->all();
                $managedModuleIdArray = $managedModuleIds->all();

                $baseQuizAttemptQuery = $baseQuizAttemptQuery
                    ->whereIn('user_id', $managedLearnerIdArray)
                    ->whereHas('quiz', function ($q) use ($managedModuleIdArray) {
                        $q->whereIn('training_module_id', $managedModuleIdArray);
                    });

                $learnerFilter = null;
            }

            // Helper closure to get top learners for a given period
            $computeTopLearners = function (string $period) use ($baseQuizAttemptQuery, $learnerFilter) {
                $startDate = match ($period) {
                    'month' => now()->subMonth(),
                    'quarter' => now()->subMonths(3),
                    default => now()->subMonth(),
                };

                $query = clone $baseQuizAttemptQuery;

                $query->where('created_at', '>=', $startDate);

                if ($learnerFilter) {
                    $query->whereHas('user', $learnerFilter);
                }

                $attempts = $query->get();

                // Group by user and take best score
                $grouped = $attempts->groupBy('user_id')->map(function ($userAttempts) {
                    $best = $userAttempts->sortByDesc('score')->first();
                    return [
                        'user' => $best->user,
                        'best_score' => $best->score,
                        'quiz_title' => $best->quiz->title ?? null,
                        'module_title' => $best->quiz->module->title ?? null,
                        'attempted_at' => $best->created_at,
                    ];
                })->values()->sortByDesc('best_score')->take(10)->values();

                return $grouped;
            };

            $topLearnersMonth = $computeTopLearners('month');
            $topLearnersQuarter = $computeTopLearners('quarter');
        }

        // ---- Continue learning ------------------------------------------------
        // Resume point: the incomplete module the learner touched most recently,
        // and the first lesson still waiting for them.
        $resume = null;

        if ($learnerModuleIds->isNotEmpty()) {
            $progressColumns = ['training_module_id', 'percentage', 'last_accessed_at'];
            $hasFirstOpenedAt = Schema::hasColumn('module_progress', 'first_opened_at');
            if ($hasFirstOpenedAt) {
                $progressColumns[] = 'first_opened_at';
            }
            $incomplete = ModuleProgress::where('user_id', $user->id)
                ->whereIn('training_module_id', $learnerModuleIdArray)
                ->where('percentage', '<', 100)
                ->get($progressColumns);

            if ($incomplete->isNotEmpty()) {
                $incompleteIds = $incomplete->pluck('training_module_id')->all();

                $lastHeartbeat = LearningTimeLog::where('user_id', $user->id)
                    ->whereIn('training_module_id', $incompleteIds)
                    ->orderByDesc('updated_at')
                    ->first();

                $opened = $hasFirstOpenedAt
                    ? $incomplete->filter(fn ($row) => $row->first_opened_at !== null)
                    : collect();
                $hasOpened = $opened->isNotEmpty();
                $candidates = $hasOpened ? $opened : $incomplete;

                $chosen = $candidates->sortByDesc(function ($row) use ($lastHeartbeat) {
                    $heartbeat = ($lastHeartbeat && (int) $lastHeartbeat->training_module_id === (int) $row->training_module_id)
                        ? $lastHeartbeat->updated_at?->timestamp
                        : null;

                    $access = $row->last_accessed_at?->timestamp;

                    return max($heartbeat ?? 0, $access ?? 0);
                })->first();

                $resumeModule = TrainingModule::find($chosen->training_module_id);

                if ($resumeModule) {
                    $moduleLessons = $resumeModule->lessons()->get(['id', 'title', 'estimated_minutes']);

                    $approvedLessonIds = $moduleLessons->isEmpty()
                        ? []
                        : LessonCompletion::where('user_id', $user->id)
                            ->whereIn('lesson_id', $moduleLessons->pluck('id'))
                            ->where('status', 'approved')
                            ->pluck('lesson_id')
                            ->all();

                    $remaining = $moduleLessons->reject(fn ($lesson) => in_array($lesson->id, $approvedLessonIds, true));

                    $resume = [
                        'module' => $resumeModule,
                        'lesson' => $remaining->first(),
                        'percentage' => round((float) $chosen->percentage, 1),
                        'minutes_left' => (int) $remaining->sum('estimated_minutes'),
                        'lessons_left' => $remaining->count(),
                        'has_opened' => $hasOpened,
                    ];
                }
            }
        }

        // Instructor teaching dashboard: their courses, the top performer, what
        // needs attention and what to do next. Admins keep the institute view.
        if ($isInstructor && !$isRealAdmin) {
            $instructorInsights = app(InstructorInsightsService::class)->overview($user);
            $instructorInsights['courses_paginated'] = $this->paginateCollection($instructorInsights['courses'], 4, 'courses_page');
            $instructorInsights['attention_paginated'] = $this->paginateCollection($instructorInsights['attention'], 3, 'attention_page');
            $instructorInsights['recommendations_paginated'] = $this->paginateCollection(collect($instructorInsights['recommendations']), 3, 'recommendations_page');
        }

        $analytics = $isRealAdmin
            ? null
            : ($isInstructor
                ? app(DashboardAnalyticsService::class)->forInstructor($user)
                : app(DashboardAnalyticsService::class)->forLearner($user));

        return view('dashboard', [
            'analytics' => $analytics,
            'stats' => $stats,
            'userStats' => $userStats,
            'adminStats' => $adminStats,
            'chartData' => $chartData,
            'enrollmentData' => $enrollmentData,
            'departmentData' => $departmentData,
            'recentModules' => $recentModules,
            'recentKnowledge' => $recentKnowledge,
            'assignments' => $assignments,
            'certificates' => $certificates,
            'userProgress' => $userProgress,
            'showReports' => $showReports,
            'topLearnersMonth' => $topLearnersMonth,
            'topLearnersQuarter' => $topLearnersQuarter,
            'resume' => $resume,
            // Null for admins and learners; drives the instructor-only panels.
            'instructorInsights' => $instructorInsights,
        ]);
    }

    private function paginateCollection($items, int $perPage, string $pageName): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'pageName' => $pageName,
                'query' => request()->query(),
            ]
        );
    }

    /**
     * Institute-wide landing page for administrators.
     *
     * Everything here is aggregated from the real tables — no demo numbers.
     * The page needs four things: headline counts with month-over-month
     * movement, a 12-month activity series for the trend chart, completion
     * aggregates for the gauge, and the work waiting on a decision.
     */
    private function adminDashboard()
    {
        $learner = fn ($query) => $query->role('learner');

        $thisMonth = now()->startOfMonth();
        $lastMonthStart = now()->copy()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = now()->copy()->subMonthNoOverflow()->endOfMonth();

        // ---- Headline counts ----------------------------------------------
        $counts = [
            'users' => User::count(),
            'learners' => User::role('learner')->count(),
            'departments' => Department::count(),
            'courses' => TrainingModule::count(),
            'active_courses' => TrainingModule::where('status', 'published')->count(),
            'enrollments' => AssignedModule::whereHas('user', $learner)->count(),
            'pending_requests' => EnrollmentRequest::where('status', 'pending')
                ->whereHas('user', $learner)
                ->count(),
            'certificates' => Certificate::whereHas('user', $learner)->count(),
            'certified_learners' => Certificate::whereHas('user', $learner)
                ->distinct('user_id')
                ->count('user_id'),
        ];

        // ---- This month vs last month -------------------------------------
        $thisMonthCounts = [
            'learners' => User::role('learner')->where('created_at', '>=', $thisMonth)->count(),
            'enrollments' => AssignedModule::whereHas('user', $learner)
                ->where('created_at', '>=', $thisMonth)
                ->count(),
            'certificates' => Certificate::whereHas('user', $learner)
                ->where('issued_at', '>=', $thisMonth->toDateString())
                ->count(),
            'courses' => TrainingModule::where('created_at', '>=', $thisMonth)->count(),
        ];

        $lastMonthCounts = [
            'learners' => User::role('learner')
                ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])
                ->count(),
            'enrollments' => AssignedModule::whereHas('user', $learner)
                ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])
                ->count(),
            'certificates' => Certificate::whereHas('user', $learner)
                ->whereBetween('issued_at', [$lastMonthStart->toDateString(), $lastMonthEnd->toDateString()])
                ->count(),
            'courses' => TrainingModule::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count(),
        ];

        $movement = [];
        foreach ($thisMonthCounts as $key => $current) {
            $previous = $lastMonthCounts[$key];

            $movement[$key] = [
                'current' => $current,
                'previous' => $previous,
                // A percentage against zero says nothing, so the view falls
                // back to "n new" when there is no baseline.
                'percent' => $previous > 0
                    ? round((($current - $previous) / $previous) * 100, 1)
                    : null,
                'direction' => $current >= $previous ? 'up' : 'down',
            ];
        }

        // ---- Completion aggregates (gauge + tables) -----------------------
        $progressBase = ModuleProgress::query()->enrolledOnly();
        $totalRows = (clone $progressBase)->count();
        $completedRows = (clone $progressBase)->where('percentage', '>=', 100)->count();
        $inProgressRows = (clone $progressBase)
            ->where('percentage', '>', 0)
            ->where('percentage', '<', 100)
            ->count();
        $notStartedRows = (clone $progressBase)->where('percentage', '<=', 0)->count();
        $averageProgress = (float) ((clone $progressBase)->avg('percentage') ?? 0);

        $completion = [
            'target' => 80,
            'total' => $totalRows,
            'completed' => $completedRows,
            'in_progress' => $inProgressRows,
            'not_started' => $notStartedRows,
            'avg_progress' => round($averageProgress, 1),
            'rate' => $totalRows > 0 ? round(($completedRows / $totalRows) * 100, 1) : 0.0,
        ];

        // ---- 12-month activity series -------------------------------------
        $months = collect(range(11, 0))
            ->map(fn ($offset) => now()->startOfMonth()->subMonthsNoOverflow($offset));
        $rangeStart = $months->first();

        $bucketByMonth = function ($rows, string $column = 'created_at') {
            return collect($rows)
                ->groupBy(fn ($row) => optional($row->{$column})->format('Y-m'))
                ->map(fn ($group) => $group->count());
        };

        $enrolmentsByMonth = $bucketByMonth(
            AssignedModule::where('created_at', '>=', $rangeStart)->get(['created_at'])
        );

        $lessonsByMonth = $bucketByMonth(
            LessonCompletion::where('status', 'approved')
                ->where('created_at', '>=', $rangeStart)
                ->get(['created_at'])
        );

        $certificatesByMonth = $bucketByMonth(
            Certificate::where('issued_at', '>=', $rangeStart->toDateString())->get(['issued_at']),
            'issued_at'
        );

        $activity = [
            'labels' => $months->map(fn ($month) => $month->format('M'))->all(),
            'periods' => $months->map(fn ($month) => $month->format('M Y'))->all(),
            'enrollments' => $months->map(fn ($month) => (int) $enrolmentsByMonth->get($month->format('Y-m'), 0))->all(),
            'completions' => $months->map(fn ($month) => (int) $lessonsByMonth->get($month->format('Y-m'), 0))->all(),
            'certificates' => $months->map(fn ($month) => (int) $certificatesByMonth->get($month->format('Y-m'), 0))->all(),
        ];

        // ---- Learners per department --------------------------------------
        $departmentLearners = Department::withCount(['users as learners_count' => $learner])
            ->get(['id', 'name']);

        $enrolmentsByDepartment = DB::table('assigned_modules')
            ->join('users', 'assigned_modules.user_id', '=', 'users.id')
            ->whereNotNull('users.department_id')
            ->select('users.department_id', DB::raw('COUNT(*) as total'))
            ->groupBy('users.department_id')
            ->pluck('total', 'department_id');

        $progressByDepartment = DB::table('module_progress')
            ->join('users', 'module_progress.user_id', '=', 'users.id')
            ->whereNotNull('users.department_id')
            ->select('users.department_id', DB::raw('AVG(module_progress.percentage) as average'))
            ->groupBy('users.department_id')
            ->pluck('average', 'department_id');

        $departmentTotal = max((int) $departmentLearners->sum('learners_count'), 1);

        $departments = $departmentLearners
            ->sortByDesc('learners_count')
            ->take(5)
            ->map(fn ($department) => [
                'id' => $department->id,
                'name' => $department->name,
                'learners' => (int) $department->learners_count,
                'enrollments' => (int) ($enrolmentsByDepartment[$department->id] ?? 0),
                'avg_progress' => round((float) ($progressByDepartment[$department->id] ?? 0), 1),
                'share' => round(($department->learners_count / $departmentTotal) * 100, 1),
            ])
            ->values();

        // ---- Work waiting on a decision -----------------------------------
        $pending = [
            'enrollment_requests' => $counts['pending_requests'],
            'module_approvals' => ModuleCompletionApproval::where('status', 'pending')->count(),
            'lesson_approvals' => LessonCompletion::where('status', 'pending')->count(),
            'retake_requests' => RetakeRequest::where('status', 'pending')->count(),
        ];

        $requests = EnrollmentRequest::with(['user.department', 'module'])
            ->where('status', 'pending')
            ->whereHas('user', $learner)
            ->latest()
            ->take(4)
            ->get();

        // ---- Course performance -------------------------------------------
        $progressRollup = DB::table('module_progress')
            ->select(
                'training_module_id',
                DB::raw('AVG(percentage) as average'),
                DB::raw('SUM(CASE WHEN percentage >= 100 THEN 1 ELSE 0 END) as completed')
            )
            ->groupBy('training_module_id')
            ->get()
            ->keyBy('training_module_id');

        $courses = TrainingModule::query()
            ->with('category')
            ->withCount([
                'lessons',
                'assignments as learners_count' => fn ($query) => $query->whereHas('user', $learner),
            ])
            ->orderByDesc('learners_count')
            ->orderBy('title')
            ->take(6)
            ->get()
            ->map(function ($course) use ($progressRollup) {
                $rollup = $progressRollup[$course->id] ?? null;
                $learners = (int) $course->learners_count;
                $completed = $rollup ? (int) $rollup->completed : 0;

                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'category' => $course->category->name ?? 'Uncategorised',
                    'status' => $course->status,
                    'lessons' => (int) $course->lessons_count,
                    'learners' => $learners,
                    'completed' => $completed,
                    'avg_progress' => round((float) ($rollup->average ?? 0), 1),
                    'completion_rate' => $learners > 0
                        ? round(min(100, ($completed / $learners) * 100), 1)
                        : 0.0,
                ];
            });

        // ---- Recent enrolments (with the progress row for that pair) ------
        $recentEnrollments = AssignedModule::with(['user.department', 'module'])
            ->whereHas('user', $learner)
            ->latest()
            ->take(6)
            ->get();

        $enrollmentProgress = ModuleProgress::whereIn('user_id', $recentEnrollments->pluck('user_id'))
            ->whereIn('training_module_id', $recentEnrollments->pluck('training_module_id'))
            ->get(['user_id', 'training_module_id', 'percentage'])
            ->keyBy(fn ($row) => $row->user_id . '-' . $row->training_module_id);

        // ---- Audit trail preview ------------------------------------------
        $activityFeed = ActivityLog::with('user')->latest('created_at')->take(6)->get();

        $dashboard = [
            'counts' => $counts,
            'movement' => $movement,
            'completion' => $completion,
            'activity' => $activity,
            'departments' => $departments,
            'pending' => $pending,
            'pending_total' => array_sum($pending),
            'requests' => $requests,
            'courses' => $courses,
            'recent_enrollments' => $recentEnrollments,
            'enrollment_progress' => $enrollmentProgress,
            'activity_feed' => $activityFeed,
        ];

        return view('dashboard', [
            'isAdminDashboard' => true,
            'adminDashboard' => $dashboard,
            'instructorInsights' => null,
        ]);
    }
}
