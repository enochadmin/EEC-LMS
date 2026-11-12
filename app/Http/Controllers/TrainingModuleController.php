<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Department;
use App\Models\MediaItem;
use App\Models\TrainingModule;
use App\Models\User;
use App\Services\MediaService;
use App\Services\PrerequisiteService;
use App\Support\ModuleAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class TrainingModuleController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage modules')->except(['index', 'show']);
    }

    public function index(Request $request)
    {
        $query = TrainingModule::with(['category', 'creator'])
            ->withCount(['lessons', 'quizzes'])
            ->latest();
        
        if ($search = $request->get('search')) {
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        
        // Learners only see the courses assigned to them here; the rest of the
        // catalogue lives on the Discover page.
        if (auth()->check() && auth()->user()->hasRole('learner')) {
            $query->whereIn('id', auth()->user()->assignedModules()->pluck('training_module_id'));
        }
        $user = $request->user();
        $isInstructorView = $user && ! $user->hasRole('admin') && $user->hasAnyRole(['instructor', 'instructor_manager']);

        if ($isInstructorView) {
            $myModules = (clone $query)
                ->where('created_by', $user->id)
                ->paginate(10, ['*'], 'created_page')
                ->appends($request->query());
            $availableModules = (clone $query)
                ->where('created_by', '!=', $user->id)
                ->paginate(10, ['*'], 'available_page')
                ->appends($request->query());
            $modules = null;
        } else {
            $modules = $query->paginate(10)->appends(['search' => $search]);
            $myModules = $availableModules = null;
        }

        $myAssignments = auth()->check()
            ? auth()->user()->assignedModules()->with('module')->latest()->take(5)->get()
            : collect();

        return view('modules.index', [
            'modules' => $modules,
            'myModules' => $myModules,
            'availableModules' => $availableModules,
            'isInstructorView' => $isInstructorView,
            'canManageAllModules' => $user && ($user->hasRole('admin') || $user->hasRole('instructor_manager')),
            'assignments' => $myAssignments,
        ]);
    }

    /**
     * Entry point for creating a module: the instructor picks a path first
     * (manual builder vs. template), instead of being dropped straight into
     * the long form.
     */
    public function create()
    {
        return view('modules.create-choice');
    }

    /**
     * The original, fully manual builder — behaviour unchanged.
     */
    public function createManual()
    {
        $categories = Category::orderBy('name')->pluck('name', 'id');
        $departments = Department::orderBy('name')->get();
        $advisorOptions = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['instructor', 'instructor_manager']))->orderBy('name')->get(['id', 'name']);

        // A new course has no dependents yet, so every existing course is a
        // valid prerequisite candidate.
        $prerequisiteOptions = TrainingModule::orderBy('title')->get(['id', 'title', 'status']);

        return view('modules.create', compact('categories', 'departments', 'advisorOptions', 'prerequisiteOptions'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'advisors' => ['nullable', 'array'],
            'advisors.*' => ['integer', 'exists:users,id'],
            'prerequisites' => ['nullable', 'array'],
            'prerequisites.*' => ['integer', 'exists:training_modules,id'],
            'description' => ['nullable', 'string'],
            'training_topics' => ['nullable', 'string', 'max:10000'],
            'learning_outcomes' => ['nullable', 'string', 'max:10000'],
            'methodology' => ['nullable', 'string', 'max:10000'],
            'target_audience' => ['nullable', 'string', 'max:10000'],
            'modality' => ['nullable', 'string', 'max:100'],
            'start_date_description' => ['nullable', 'string', 'max:255'],
            'difficulty_level' => ['nullable', Rule::in(['Beginner', 'Intermediate', 'Advanced'])],
            'certificate_description' => ['nullable', 'string', 'max:255'],
            'provider_name' => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'archived'])],
            'course_type' => ['required', Rule::in(['sequential', 'free'])],
            'assignment_submission_required' => ['nullable', 'boolean'],
            'peer_feedback_required' => ['nullable', 'boolean'],
            // A module can carry as many handouts and intro videos as it needs.
            'pdf_files' => ['nullable', 'array', 'max:20'],
            'pdf_files.*' => ['file', 'mimes:pdf', 'max:10240'], // 10MB each
            'video_files' => ['nullable', 'array', 'max:10'],
            'video_files.*' => ['file', 'mimes:mp4,webm', 'max:30720'], // Browser-playable MP4/WebM, 30MB each
            'youtube_link' => ['nullable', 'url', 'max:255'],
        ]);

        $data['created_by'] = $request->user()->id;
        $data['status'] = $data['status'] ?? 'draft';
        $data['assignment_submission_required'] = $request->boolean('assignment_submission_required');
        $data['peer_feedback_required'] = $request->boolean('peer_feedback_required');

        // Handle YouTube link
        if ($request->filled('youtube_link')) {
            $data['youtube_link'] = $this->extractYouTubeId($request->youtube_link)
                ? $request->youtube_link
                : null;
        }

        // Uploads live in media_items, never on the module row.
        unset($data['pdf_files'], $data['video_files'], $data['prerequisites']);

        $module = TrainingModule::create($data);

        $this->storeUploads($module, $request);

        // Advisors are the people a learner can ask for help on this course.
        if ($request->has('advisors')) {
            $module->advisors()->syncWithPivotValues(
                $request->input('advisors', []),
                ['assigned_by' => $request->user()->id]
            );
        }

        // Prerequisites decide who is allowed to enrol in this course.
        $module->prerequisites()->sync(
            collect($request->input('prerequisites', []))->map(fn ($id) => (int) $id)->unique()->all()
        );

        return redirect()
            ->route('modules.show', $module)
            ->with('status', 'Training module created successfully.');
    }

    public function show(TrainingModule $module)
    {
        $module->load(['lessons', 'quizzes.questions', 'category', 'department', 'advisors', 'assignments.user', 'media', 'prerequisites']);

        $user = auth()->user();

        // Learners need the module's own material (intro video, PDF, description)
        // plus the review state of every lesson, so the page is the single place
        // to consume the module instead of a table of contents.
        $isEnrolled = $user->assignedModules()
            ->where('training_module_id', $module->id)
            ->exists();

        $lessonCompletions = \App\Models\LessonCompletion::where('user_id', $user->id)
            ->where('training_module_id', $module->id)
            ->get()
            ->keyBy('lesson_id');

        $progress = $isEnrolled
            ? app(\App\Services\ProgressService::class)->summary($user->id, $module->id)
            : null;

        // Record an actual learner visit separately from progress initialization
        // so a newly assigned course is not presented as something to resume.
        if ($isEnrolled && $user->hasRole('learner') && Schema::hasColumn('module_progress', 'first_opened_at')) {
            $moduleProgress = \App\Models\ModuleProgress::firstOrCreate(
                ['user_id' => $user->id, 'training_module_id' => $module->id],
                ['first_opened_at' => now()]
            );

            if (! $moduleProgress->first_opened_at) {
                $moduleProgress->update(['first_opened_at' => now()]);
            }
        }

        // Prerequisite state decides whether the learner can enrol at all.
        $prerequisiteState = null;
        $missingPrerequisites = collect();

        if ($user->hasRole('learner')) {
            $prerequisiteState = app(PrerequisiteService::class)->stateFor($user, [$module])[$module->id] ?? null;
            $missingPrerequisites = $prerequisiteState['missing'] ?? collect();
        }

        $hasStartedLearning = $isEnrolled && (
            $lessonCompletions->isNotEmpty()
            || session()->get("module_started_{$module->id}", false)
            || \App\Models\LearningTimeLog::where('user_id', $user->id)
                ->where('training_module_id', $module->id)
                ->where('lesson_id', '>', 0)
                ->exists()
        );

        return view('modules.show', [
            'module' => $module,
            'isEnrolled' => $isEnrolled,
            'hasStartedLearning' => $hasStartedLearning,
            'lessonCompletions' => $lessonCompletions,
            'progress' => $progress,
            'prerequisiteState' => $prerequisiteState,
            'missingPrerequisites' => $missingPrerequisites,
            'canManageModule' => $user->can('manage modules') && ModuleAccess::canManage($user, $module),
            'canAssignModule' => ModuleAccess::canAssignLearners($user, $module),
        ]);
    }

    public function edit(TrainingModule $module)
    {
        $this->authorizeModuleManagement($module);

        $categories = Category::orderBy('name')->pluck('name', 'id');
        $departments = Department::orderBy('name')->get();
        $advisorOptions = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['instructor', 'instructor_manager']))->orderBy('name')->get(['id', 'name']);
        $selectedAdvisors = $module->advisors()->pluck('users.id')->all();

        // Courses that already depend on this one are excluded, so a
        // prerequisite chain can never loop back on itself.
        $prerequisiteOptions = app(PrerequisiteService::class)->selectableModules($module);
        $selectedPrerequisites = $module->prerequisites()->pluck('training_modules.id')->all();

        return view('modules.edit', compact(
            'module',
            'categories',
            'departments',
            'advisorOptions',
            'selectedAdvisors',
            'prerequisiteOptions',
            'selectedPrerequisites'
        ));
    }

    public function update(Request $request, TrainingModule $module)
    {
        $this->authorizeModuleManagement($module);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'advisors' => ['nullable', 'array'],
            'advisors.*' => ['integer', 'exists:users,id'],
            'description' => ['nullable', 'string'],
            'training_topics' => ['nullable', 'string', 'max:10000'],
            'learning_outcomes' => ['nullable', 'string', 'max:10000'],
            'methodology' => ['nullable', 'string', 'max:10000'],
            'target_audience' => ['nullable', 'string', 'max:10000'],
            'modality' => ['nullable', 'string', 'max:100'],
            'start_date_description' => ['nullable', 'string', 'max:255'],
            'difficulty_level' => ['nullable', Rule::in(['Beginner', 'Intermediate', 'Advanced'])],
            'certificate_description' => ['nullable', 'string', 'max:255'],
            'provider_name' => ['nullable', 'string', 'max:255'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'course_type' => ['required', Rule::in(['sequential', 'free'])],
            'assignment_submission_required' => ['nullable', 'boolean'],
            'peer_feedback_required' => ['nullable', 'boolean'],
            'prerequisites' => ['nullable', 'array'],
            'prerequisites.*' => ['integer', 'exists:training_modules,id'],
            'pdf_files' => ['nullable', 'array', 'max:20'],
            'pdf_files.*' => ['file', 'mimes:pdf', 'max:10240'],
            'video_files' => ['nullable', 'array', 'max:10'],
            'video_files.*' => ['file', 'mimes:mp4,webm', 'max:30720'],
            'youtube_link' => ['nullable', 'url', 'max:255'],
            'remove_media' => ['nullable', 'array'],
            'remove_media.*' => ['integer'],
            'media_titles' => ['nullable', 'array'],
            'media_titles.*' => ['nullable', 'string', 'max:255'],
        ]);

        // A course may not require itself, directly or through a chain —
        // otherwise neither course could ever be started.
        $invalidPrerequisites = app(PrerequisiteService::class)
            ->invalidPrerequisiteIds($module, $request->input('prerequisites', []));

        if ($invalidPrerequisites !== []) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'A course cannot require itself, directly or through another course. Please choose different prerequisites.');
        }

        // Handle YouTube link
        if ($request->filled('youtube_link')) {
            $data['youtube_link'] = $this->extractYouTubeId($request->youtube_link)
                ? $request->youtube_link
                : null;
        } elseif ($request->has('youtube_link') && empty($request->youtube_link)) {
            $data['youtube_link'] = null;
        }

        unset($data['pdf_files'], $data['video_files'], $data['remove_media'], $data['media_titles'], $data['prerequisites']);
        $data['assignment_submission_required'] = $request->boolean('assignment_submission_required');
        $data['peer_feedback_required'] = $request->boolean('peer_feedback_required');

        $module->update($data);

        // Files ticked for deletion first, then renames, then anything added.
        app(MediaService::class)->removeByIds($module, $request->input('remove_media', []));
        app(MediaService::class)->updateTitles($module, $request->input('media_titles', []));
        $this->storeUploads($module, $request);

        // Advisors are the people a learner can ask for help on this course.
        if ($request->has('advisors')) {
            $module->advisors()->syncWithPivotValues(
                $request->input('advisors', []),
                ['assigned_by' => $request->user()->id]
            );
        }

        // Prerequisites decide who is allowed to enrol in this course.
        $module->prerequisites()->sync(
            collect($request->input('prerequisites', []))->map(fn ($id) => (int) $id)->unique()->all()
        );

        return redirect()
            ->route('modules.show', $module)
            ->with('status', 'Training module updated.');
    }

    /**
     * Save the PDFs and videos picked in the module form as media rows, so a
     * course can hold several handouts and several intro videos at once.
     */
    private function storeUploads(TrainingModule $module, Request $request): void
    {
        $media = app(MediaService::class);

        $media->storeFiles($module, $request->file('pdf_files', []), MediaItem::KIND_DOCUMENT, 'modules/pdfs');
        $media->storeFiles($module, $request->file('video_files', []), MediaItem::KIND_VIDEO, 'modules/videos');
    }

    public function destroy(TrainingModule $module)
    {
        $this->authorizeModuleManagement($module);

        // Every stored video and document goes with the module.
        app(MediaService::class)->deleteAll($module);

        $module->delete();

        return redirect()
            ->route('modules.index')
            ->with('status', 'Training module removed.');
    }

    public function publish(TrainingModule $module)
    {
        $this->authorizeModuleManagement($module);

        $module->update(['status' => 'published']);

        return redirect()
            ->route('modules.show', $module)
            ->with('status', 'Training module published.');
    }

    /**
     * Extract YouTube video ID from URL
     */
    private function extractYouTubeId($url)
    {
        if (empty($url)) {
            return false;
        }

        // Pattern to match YouTube URLs
        $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/';
        
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }

        return false;
    }

    private function authorizeModuleManagement(TrainingModule $module): void
    {
        abort_unless(ModuleAccess::canManage(request()->user(), $module), 403);
    }
}
