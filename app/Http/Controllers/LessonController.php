<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\MediaItem;
use App\Models\TrainingModule;
use Illuminate\Http\Request;
use App\Services\MediaService;
use App\Support\ModuleAccess;
use Illuminate\Support\Facades\Storage;

class LessonController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage lessons')->except(['show', 'complete', 'index']);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->get('search'));

        // Instructors only see lessons in courses they manage; admins see the lot.
        $moduleIds = $user->hasRole('admin')
            ? null
            : app(\App\Services\InstructorInsightsService::class)->managedModuleIds($user);

        $query = Lesson::query()
            ->with(['module.category', 'module.creator', 'module.advisors', 'creator'])
            ->withCount('quizzes')
            ->when($moduleIds !== null, fn ($scoped) => $scoped->whereIn('training_module_id', $moduleIds))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($matching) use ($search) {
                    $matching->where('title', 'like', "%{$search}%")
                        ->orWhere('content', 'like', "%{$search}%")
                        ->orWhereHas('module', fn ($module) => $module->where('title', 'like', "%{$search}%"));
                });
            })
            ->orderBy('training_module_id')
            ->orderBy('order');

        $lessons = $query->get();

        // Group by course so the page reads as a syllabus, not a flat dump.
        $courses = $lessons
            ->groupBy('training_module_id')
            ->map(function ($rows) use ($user) {
                $module = $rows->first()->module;

                return [
                    'module' => $module,
                    'lessons' => $rows,
                    'minutes' => (int) $rows->sum('estimated_minutes'),
                    'quizzes' => (int) $rows->sum('quizzes_count'),
                    'editable' => $rows->filter(fn (Lesson $lesson) => $lesson->canBeEditedBy($user))->count(),
                ];
            })
            ->sortBy(fn ($course) => $course['module']->title)
            ->values();

        $editableCount = $lessons->filter(fn (Lesson $lesson) => $lesson->canBeEditedBy($user))->count();

        return view('lessons.index', [
            'courses' => $courses,
            'search' => $search,
            'stats' => [
                'courses' => $courses->count(),
                'lessons' => $lessons->count(),
                'minutes' => (int) $lessons->sum('estimated_minutes'),
                'quizzes' => (int) $lessons->sum('quizzes_count'),
                'editable' => $editableCount,
            ],
        ]);
    }

    public function show(TrainingModule $module, Lesson $lesson)
    {
        $user = auth()->user();

        abort_if($lesson->training_module_id !== $module->id, 404);

        // Ensure learner is enrolled for this module
        if ($user->hasRole('learner')) {
            $assignment = \App\Models\AssignedModule::where('training_module_id', $module->id)
                ->where('user_id', $user->id)
                ->first();

            if (! $assignment) {
                return redirect()->route('modules.show', $module)
                    ->with('error', 'You are not enrolled in this module or your enrollment is pending approval.');
            }

            if ($module->course_type === 'sequential' && ! $this->lessonIsUnlocked($module, $lesson, $user->id)) {
                return redirect()->route('modules.show', $module)->with('error', 'Complete and receive approval for the previous lesson first.');
            }

            session()->put("module_started_{$module->id}", true);
            \App\Models\LessonTimeSession::startOrResume($user->id, $module->id, $lesson->id);
        }

        $completion = LessonCompletion::where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        // Only a submission awaiting review blocks the page. Approved lessons
        // stay readable so learners can revise material they have finished.
        if ($completion && $completion->status === 'pending') {
            return view('retake_requests.locked', [
                'type' => 'lesson',
                'item' => $lesson,
                'module' => $module,
                'existingRequest' => (object) [
                    'status' => 'pending',
                    'created_at' => $completion->created_at,
                ],
                'isCompletionRequest' => true,
            ]);
        }

        $lesson->load([
            'quizzes.questions',
            'quizzes.attempts' => fn ($q) => $q->where('user_id', $user->id)->orderByDesc('submitted_at'),
        ]);

        return view('lessons.show', compact('module', 'lesson', 'completion'));
    }

    /**
     * Mark a lesson as completed by the authenticated user.
     */
    public function complete(TrainingModule $module, Lesson $lesson)
    {
        $user = auth()->user();

        abort_unless($user->hasRole('learner') && ! $user->hasRole('admin'), 403, 'Only learners can submit lesson completion.');

        // ensure lesson belongs to module
        abort_if($lesson->training_module_id !== $module->id, 404);

        // User must be enrolled/assigned
        $assignment = \App\Models\AssignedModule::where('training_module_id', $module->id)
            ->where('user_id', $user->id)
            ->with('assigner') // Eager load assigner
            ->first();

        if (!$assignment) {
            return redirect()->back()->with('error', 'You are not enrolled in this module.');
        }

        if ($module->course_type === 'sequential' && ! $this->lessonIsUnlocked($module, $lesson, $user->id)) {
            abort(403, 'Complete and receive approval for the previous lesson first.');
        }

        if ($lesson->quizzes()->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $user->id)->where('status', 'passed'))->exists()) {
            return redirect()->route('modules.lessons.show', [$module, $lesson])->with('error', 'Pass this lesson’s quiz before submitting the lesson for approval.');
        }

        $completion = LessonCompletion::firstOrNew([
            'user_id' => $user->id,
            'training_module_id' => $module->id,
            'lesson_id' => $lesson->id,
        ]);

        if ($completion->exists && $completion->status === 'approved') {
            if (request()->wantsJson() || request()->ajax()) {
                return response()->json([
                    'training_module_id' => $module->id,
                    'status' => 'approved',
                ]);
            }

            return redirect()
                ->route('modules.lessons.show', [$module, $lesson])
                ->with('status', 'This lesson is already approved.');
        }

        $isNewSubmission = ! $completion->exists || $completion->status === 'rejected';

        if ($isNewSubmission) {
            $session = \App\Models\LessonTimeSession::finalizeOnSubmit(
                $user,
                $lesson,
                (int) request()->input('client_active_seconds', 0)
            );

            $completion->status = 'pending';
            $completion->first_opened_at = $session->opened_at;
            $completion->submitted_at = $session->submitted_at;
            $completion->elapsed_seconds = $session->elapsed_seconds;
            $completion->active_seconds = $session->active_seconds;
            $completion->rush_flag = $session->rush_flag;
            $completion->rush_reason = $session->rush_reason;
            $completion->rejection_reason = null;
            $completion->reviewed_by = null;
            $completion->reviewed_at = null;
            $completion->save();

            app(\App\Services\NotificationService::class)->lessonSubmitted($completion);
        }

        $progress = app(\App\Services\ProgressService::class)->recalculate($user->id, $module->id);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'training_module_id' => $module->id,
                'completed_lessons' => $progress->completed_lessons,
                'total_lessons' => $progress->total_lessons,
                'percentage' => $progress->percentage,
                'status' => $completion->status,
                'assignment_status' => $assignment->status,
            ]);
        }

        return redirect()
            ->route('modules.lessons.show', [$module, $lesson])
            ->with('status', 'Lesson submitted. Waiting for your instructor to review it.');
    }

    private function lessonIsUnlocked(TrainingModule $module, Lesson $lesson, int $userId): bool
    {
        $lessons = $module->lessons()->get();
        foreach ($lessons as $candidate) {
            if ($candidate->id === $lesson->id) return true;
            $approved = LessonCompletion::where('user_id', $userId)->where('lesson_id', $candidate->id)->where('status', 'approved')->exists();
            $quizzesPassed = !$candidate->quizzes()->exists() || !$candidate->quizzes()->whereDoesntHave('attempts', fn ($q) => $q->where('user_id', $userId)->where('status', 'passed'))->exists();
            if (!$approved || !$quizzesPassed) return false;
        }
        return false;
    }

    public function create(Request $request)
    {
        $user = $request->user();

        // Authors and advisors may add lessons; a course you only enrolled
        // learners into is not yours to write content for.
        $modules = TrainingModule::query()
            ->when(! $user->hasRole('admin'), function ($query) use ($user) {
                $query->where('created_by', $user->id)
                    ->orWhereHas('advisors', fn ($advisor) => $advisor->whereKey($user->id));
            })
            ->orderBy('title')->pluck('title', 'id');
        $selectedModule = $request->integer('module_id');
        if ($selectedModule) {
            $this->authorizeModuleManagement(TrainingModule::findOrFail($selectedModule));
        }

        return view('lessons.create', [
            'modules' => $modules,
            'selectedModule' => $selectedModule,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'training_module_id' => ['required', 'exists:training_modules,id'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            // A lesson can hold as many handouts and videos as it needs.
            'pdf_files' => ['nullable', 'array', 'max:20'],
            'pdf_files.*' => ['file', 'mimes:pdf', 'max:10240'], // 10MB each
            'video_files' => ['nullable', 'array', 'max:10'],
            'video_files.*' => ['file', 'mimes:mp4,webm', 'max:30720'], // Browser-playable MP4/WebM, 30MB each
            'youtube_link' => ['nullable', 'url', 'max:255'],
            'youtube_links' => ['nullable', 'array'],
            'youtube_links.*' => ['nullable', 'url', 'max:255'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
            'order' => ['nullable', 'integer', 'min:0'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1'],
        ]);
        $module = TrainingModule::findOrFail($data['training_module_id']);
        $this->authorizeModuleManagement($module);

        // Handle YouTube links (single and multiple)
        $links = [];
        if ($request->filled('youtube_link')) {
            $links[] = $request->youtube_link;
        }
        if ($request->filled('youtube_links')) {
            $links = array_merge($links, array_filter($request->youtube_links));
        }
        $links = array_values(array_unique(array_filter($links)));

        $data['youtube_link'] = $links[0] ?? null; // keep first for backward compatibility
        $data['youtube_links'] = !empty($links) ? json_encode($links) : null;

        // Uploads live in media_items, never on the lesson row.
        unset($data['pdf_files'], $data['video_files']);

        $data['created_by'] = $request->user()->id;

        $lesson = Lesson::create($data);

        $this->storeUploads($lesson, $request);

        // Tasks changed: refresh totals for everyone enrolled.
        app(\App\Services\ProgressService::class)->recalculateForModule($lesson->training_module_id);

        return redirect()
            ->route('modules.show', $lesson->module)
            ->with('status', 'Lesson created.');
    }

    public function edit(Lesson $lesson)
    {
        abort_unless($lesson->canBeEditedBy(request()->user()), 403, 'Only the lesson author, the course advisor or an administrator can change this lesson.');
        $modules = TrainingModule::orderBy('title')->pluck('title', 'id');

        return view('lessons.edit', compact('lesson', 'modules'));
    }

    public function update(Request $request, Lesson $lesson)
    {
        abort_unless($lesson->canBeEditedBy(request()->user()), 403, 'Only the lesson author, the course advisor or an administrator can change this lesson.');
        $data = $request->validate([
            'training_module_id' => ['required', 'exists:training_modules,id'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'pdf_files' => ['nullable', 'array', 'max:20'],
            'pdf_files.*' => ['file', 'mimes:pdf', 'max:10240'],
            'video_files' => ['nullable', 'array', 'max:10'],
            'video_files.*' => ['file', 'mimes:mp4,webm', 'max:30720'],
            'youtube_link' => ['nullable', 'url', 'max:255'],
            'youtube_links' => ['nullable', 'array'],
            'youtube_links.*' => ['nullable', 'url', 'max:255'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
            'order' => ['nullable', 'integer', 'min:0'],
            'estimated_minutes' => ['nullable', 'integer', 'min:1'],
            'remove_media' => ['nullable', 'array'],
            'remove_media.*' => ['integer'],
            'media_titles' => ['nullable', 'array'],
            'media_titles.*' => ['nullable', 'string', 'max:255'],
        ]);
        $this->authorizeModuleManagement(TrainingModule::findOrFail($data['training_module_id']));

        // Handle YouTube links (single and multiple)
        $links = [];
        if ($request->filled('youtube_link')) {
            $links[] = $request->youtube_link;
        }
        if ($request->filled('youtube_links')) {
            $links = array_merge($links, array_filter($request->youtube_links));
        }
        $links = array_values(array_unique(array_filter($links)));

        if ($request->has('youtube_link') && empty($request->youtube_link) && empty($request->youtube_links)) {
            $data['youtube_link'] = null;
            $data['youtube_links'] = null;
        } else {
            $data['youtube_link'] = $links[0] ?? null; // keep first for backward compatibility
            $data['youtube_links'] = !empty($links) ? json_encode($links) : null;
        }

        unset($data['pdf_files'], $data['video_files'], $data['remove_media'], $data['media_titles']);

        $lesson->update($data);

        // Files ticked for deletion first, then renames, then anything added.
        app(MediaService::class)->removeByIds($lesson, $request->input('remove_media', []));
        app(MediaService::class)->updateTitles($lesson, $request->input('media_titles', []));
        $this->storeUploads($lesson, $request);

        return redirect()
            ->route('modules.show', $lesson->module)
            ->with('status', 'Lesson updated.');
    }

    /**
     * Save the PDFs and videos picked in the lesson form as media rows, so a
     * lesson can hold several handouts and several videos at once.
     */
    private function storeUploads(Lesson $lesson, Request $request): void
    {
        $media = app(MediaService::class);

        $media->storeFiles($lesson, $request->file('pdf_files', []), MediaItem::KIND_DOCUMENT, 'lessons/pdfs');
        $media->storeFiles($lesson, $request->file('video_files', []), MediaItem::KIND_VIDEO, 'lessons/videos');
    }

    public function destroy(Lesson $lesson)
    {
        $module = $lesson->module;
        abort_unless($lesson->canBeEditedBy(request()->user()), 403, 'Only the lesson author, the course advisor or an administrator can change this lesson.');

        // Delete associated files
        if ($lesson->video_path && Storage::disk('public')->exists($lesson->video_path)) {
            Storage::disk('public')->delete($lesson->video_path);
        }
        if ($lesson->pdf_file_path && Storage::disk('public')->exists($lesson->pdf_file_path)) {
            Storage::disk('public')->delete($lesson->pdf_file_path);
        }

        // Every stored video and document goes with the lesson.
        app(MediaService::class)->deleteAll($lesson);

        $lesson->delete();

        // A task was removed: shrink the totals for enrolled learners.
        app(\App\Services\ProgressService::class)->recalculateForModule($module->id);

        return redirect()
            ->route('modules.show', $module)
            ->with('status', 'Lesson removed.');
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
        $user = request()->user();

        if (ModuleAccess::canManage($user, $module)) {
            return;
        }

        // A manager can appoint an advisor to a course; the advisor may then
        // write and edit that course's lessons without owning the course.
        abort_unless($module->advisors()->whereKey($user->id)->exists(), 403);
    }
}
