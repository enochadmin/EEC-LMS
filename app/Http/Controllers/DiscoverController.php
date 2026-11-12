<?php

namespace App\Http\Controllers;

use App\Models\AssignedModule;
use App\Models\Category;
use App\Models\Department;
use App\Models\EnrollmentRequest;
use App\Models\TrainingModule;
use App\Services\PrerequisiteService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Course catalogue for learners.
 *
 * Shows every published course the learner is *not* already in, so requesting
 * enrolment never leads to a duplicate. Filters are server-side and survive
 * pagination via appends().
 */
class DiscoverController extends Controller
{
    /** Rows per page in the catalogue. */
    private const PER_PAGE = 8;

    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user->hasRole('learner')) {
            return redirect()->route('modules.index')
                ->with('error', 'Discover is the learner catalogue. Use Modules to manage your courses.');
        }

        $prerequisites = app(PrerequisiteService::class);
        $assignedIds = $user->assignedModules()->pluck('training_module_id');

        // A pending request already exists — show it as "requested" rather than
        // letting the learner submit the same request twice.
        $pendingIds = EnrollmentRequest::where('user_id', $user->id)
            ->where('status', 'pending')
            ->pluck('training_module_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $query = TrainingModule::with(['category', 'creator.department', 'prerequisites:id,title'])
            ->withCount(['lessons', 'quizzes'])
            ->where('status', 'published')
            ->whereNotIn('id', $assignedIds);

        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->get('category')) {
            $query->where('category_id', $categoryId);
        }

        // Modules have no owning department of their own, so the filter uses the
        // department of the instructor who created the course.
        if ($departmentId = $request->get('department')) {
            $query->where(function ($departmentQuery) use ($departmentId) {
                $departmentQuery->where('department_id', $departmentId)
                    ->orWhere(function ($fallback) use ($departmentId) {
                        $fallback->whereNull('department_id')
                            ->whereHas('creator', fn ($creator) => $creator->where('department_id', $departmentId));
                    });
            });
        }

        // The catalogue is small enough to annotate in one pass; doing it here
        // keeps the tab counts honest across pages, not just the visible page.
        $catalogue = $query->orderBy('title')->get();
        $state = $prerequisites->stateFor($user, $catalogue);

        $lockedIds = collect($state)
            ->filter(fn (array $row) => $row['locked'])
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->all();

        $tab = in_array($request->get('tab'), ['all', 'ready', 'requested', 'locked'], true)
            ? $request->get('tab')
            : 'all';

        $rows = match ($tab) {
            'requested' => $catalogue->whereIn('id', $pendingIds),
            'ready' => $catalogue->whereNotIn('id', $lockedIds),
            'locked' => $catalogue->whereIn('id', $lockedIds),
            default => $catalogue,
        };

        $page = LengthAwarePaginator::resolveCurrentPage();
        $modules = new LengthAwarePaginator(
            $rows->forPage($page, self::PER_PAGE)->values(),
            $rows->count(),
            self::PER_PAGE,
            $page,
            ['path' => route('discover.index')]
        );
        $modules->appends($request->query());

        // List is the default; the toggle in the corner flips to cards and the
        // choice survives paging, tab and filter changes via the query string.
        $view = $request->get('view') === 'grid' ? 'grid' : 'list';

        return view('discover.index', [
            'view' => $view,
            'modules' => $modules,
            'categories' => Category::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'pendingIds' => $pendingIds,
            'prerequisiteState' => $state,
            'tab' => $tab,
            'counts' => [
                'all' => $catalogue->count(),
                'ready' => $catalogue->count() - count($lockedIds),
                'requested' => $catalogue->whereIn('id', $pendingIds)->count(),
                'locked' => count($lockedIds),
            ],
        ]);
    }

    /**
     * The course brochure: what it covers, what it needs first, and the request
     * button. Learners who are already enrolled are sent to the course itself.
     */
    public function show(Request $request, TrainingModule $module)
    {
        $user = $request->user();

        abort_unless($user->hasRole('learner'), 403);
        abort_unless($module->status === 'published', 404);

        $enrolled = AssignedModule::where('training_module_id', $module->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($enrolled) {
            return redirect()->route('modules.show', $module);
        }

        $module->load([
            'category',
            'creator.department',
            'prerequisites:id,title,description',
            'lessons' => fn ($query) => $query->orderBy('order'),
            'quizzes',
        ]);

        $prerequisites = app(PrerequisiteService::class);
        $state = $prerequisites->stateFor($user, [$module])[$module->id];

        $isPending = EnrollmentRequest::where('user_id', $user->id)
            ->where('training_module_id', $module->id)
            ->where('status', 'pending')
            ->exists();

        $related = TrainingModule::with('category')
            ->withCount('lessons')
            ->where('status', 'published')
            ->where('id', '!=', $module->id)
            ->when($module->category_id, fn ($query) => $query->where('category_id', $module->category_id))
            ->take(3)
            ->get();

        return view('discover.show', [
            'module' => $module,
            'prerequisite' => $state,
            'isPending' => $isPending,
            'related' => $related,
            'learnerCount' => AssignedModule::where('training_module_id', $module->id)->count(),
            'minutes' => (int) $module->lessons->sum('estimated_minutes'),
        ]);
    }
}