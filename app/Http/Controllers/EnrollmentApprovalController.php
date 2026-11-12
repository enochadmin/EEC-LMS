<?php

namespace App\Http\Controllers;

use App\Models\AssignedModule;
use App\Models\EnrollmentRequest;
use App\Models\TrainingModule;
use App\Services\PrerequisiteService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class EnrollmentApprovalController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(
                $request->user()->hasRole('admin') || $request->user()->can('approve enrollments'),
                403,
                'You are not allowed to review course enrollments.'
            );

            return $next($request);
        });
    }

    /**
     * Course enrolment requests, on the shared approval screen.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');

        $status = in_array($request->get('status'), ['pending', 'approved', 'rejected'], true)
            ? $request->get('status')
            : 'pending';

        $search = trim((string) $request->get('search'));

        $counts = [
            'pending' => $this->scoped($user, $isAdmin)->where('status', 'pending')->count(),
            'approved' => $this->scoped($user, $isAdmin)->where('status', 'approved')->count(),
            'rejected' => $this->scoped($user, $isAdmin)->where('status', 'rejected')->count(),
            'this_week' => $this->scoped($user, $isAdmin)->where('decided_at', '>=', now()->startOfWeek())->count(),
        ];

        $requests = $this->scoped($user, $isAdmin)
            ->with(['user.department', 'module.category', 'decider'])
            ->where('status', $status)
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $matching) use ($search) {
                    $matching->whereHas('user', function ($learner) use ($search) {
                        $learner->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('module', fn ($module) => $module->where('title', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->appends(['status' => $status, 'search' => $search ?: null]);

        // Flag requests that cannot be approved yet, before the reviewer clicks.
        $prerequisites = app(PrerequisiteService::class);
        $missingPrerequisites = $requests->getCollection()
            ->mapWithKeys(fn (EnrollmentRequest $row) => [
                $row->id => ($row->user && $row->module)
                    ? $prerequisites->missingFor($row->user, $row->module)
                    : collect(),
            ]);

        $items = $requests->through(function (EnrollmentRequest $row) use ($missingPrerequisites) {
            $missing = $missingPrerequisites[$row->id] ?? collect();
            $isPending = $row->status === 'pending';

            return [
                'name' => $row->user?->name ?? __('Removed learner'),
                'kind' => __('Enrolment'),
                'target' => $row->module?->title ?? __('Course removed'),
                'source' => $row->module?->category?->name,
                'detail' => $row->user?->email,
                'meta' => [
                    ['label' => __('Requested'), 'value' => $row->created_at?->format('j M Y, H:i')],
                    ['label' => __('Department'), 'value' => $row->user?->department?->name ?? __('—')],
                ],
                'warning' => $missing->isNotEmpty()
                    ? __('Prerequisite missing: :list', ['list' => $missing->pluck('title')->implode(', ')])
                    : null,
                'status' => $row->status,
                'decided_at' => $row->decided_at,
                'decided_by' => $row->decider?->name,
                'reason' => $row->decision_reason,
                'approve' => $isPending ? ['url' => route('enrollment-approvals.approve', $row), 'method' => 'PATCH'] : null,
                'reject' => $isPending ? ['url' => route('enrollment-approvals.reject', $row), 'method' => 'DELETE'] : null,
                'approve_fields' => [],
            ];
        });

        return view('approvals.index', [
            'pageTitle' => __('Enrolment approvals'),
            'pageSubtitle' => $isAdmin
                ? __('Every course request across the institute, with who decided what and when.')
                : __('Requests for the courses you own or advise.'),
            'eyebrow' => __('Approvals'),
            'routeName' => 'enrollment-approvals.index',
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
            'items' => $items,
            'canDecide' => true,
            'emptyTitle' => $status === 'pending' ? __('No requests waiting') : __('Nothing here'),
            'emptyHint' => $status === 'pending'
                ? __('New enrolment requests will appear here.')
                : __('Decided requests are kept for reference.'),
        ]);
    }

    /**
     * Approve a pending enrollment.
     */
    public function approve(Request $request, EnrollmentRequest $enrollmentRequest)
    {
        $this->authorizeReviewer($request, $enrollmentRequest);

        if ($enrollmentRequest->status !== 'pending') {
            return redirect()->back()->with('status', 'This enrollment request has already been processed.');
        }

        $user = $request->user();
        $module = TrainingModule::findOrFail($enrollmentRequest->training_module_id);

        // Re-check prerequisites at approval time: the learner's history may
        // have been corrected, or the rule changed after the request was sent.
        $prerequisites = app(PrerequisiteService::class);
        $missing = $prerequisites->missingFor($enrollmentRequest->user, $module);

        if ($missing->isNotEmpty()) {
            $enrollmentRequest->update([
                'status' => 'rejected',
                'decided_by' => $user->id,
                'decided_at' => now(),
                'decision_reason' => $prerequisites->blockMessage($missing),
            ]);

            app(\App\Services\NotificationService::class)->enrollmentDecided(
                $module,
                $enrollmentRequest->user,
                false,
                null,
                $prerequisites->blockMessage($missing),
            );

            return redirect()->back()->with('error', $prerequisites->blockMessage($missing) . ' The request was declined.');
        }

        // Create the enrollment (a unique index makes this idempotent).
        $assignment = AssignedModule::firstOrCreate(
            [
                'training_module_id' => $module->id,
                'user_id' => $enrollmentRequest->user_id,
            ],
            [
                'assigned_by' => $user->id,
                'due_date' => null,
                'status' => 'in_progress',
            ]
        );

        // Initialise progress from the module's task list.
        app(\App\Services\ProgressService::class)->recalculate($assignment->user_id, $module->id);

        $enrollmentRequest->update([
            'status' => 'approved',
            'decided_by' => $user->id,
            'decided_at' => now(),
            'decision_reason' => null,
        ]);

        app(\App\Services\NotificationService::class)->enrollmentDecided($module, $assignment->user, true, $assignment);

        return redirect()->back()->with('status', 'Enrollment request approved.');
    }

    /**
     * Reject a pending enrollment. The reason is kept on the row so the learner
     * (and an admin later) can see why.
     */
    public function reject(Request $request, EnrollmentRequest $enrollmentRequest)
    {
        $this->authorizeReviewer($request, $enrollmentRequest);

        if ($enrollmentRequest->status !== 'pending') {
            return redirect()->back()->with('status', 'This enrollment request has already been processed.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Give the learner a reason so they know what to fix.',
        ]);

        $enrollmentRequest->update([
            'status' => 'rejected',
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
            'decision_reason' => $data['reason'],
        ]);

        app(\App\Services\NotificationService::class)->enrollmentDecided(
            $enrollmentRequest->module,
            $enrollmentRequest->user,
            false,
            null,
            $data['reason'],
        );

        return redirect()->back()->with('status', 'Enrollment request rejected.');
    }

    /**
     * Admins review everything; everyone else only the courses they own or advise.
     */
    private function scoped($user, bool $isAdmin): Builder
    {
        return EnrollmentRequest::query()
            ->when(! $isAdmin, function (Builder $query) use ($user) {
                $query->whereHas('module', function ($module) use ($user) {
                    $module->where('created_by', $user->id)
                        ->orWhereHas('advisors', fn ($advisor) => $advisor->where('users.id', $user->id));
                });
            });
    }

    private function authorizeReviewer(Request $request, EnrollmentRequest $enrollmentRequest): void
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || $user->can('approve enrollments'), 403);

        if ($user->hasRole('admin')) {
            return;
        }

        $module = $enrollmentRequest->module;
        abort_unless(
            $module && ((int) $module->created_by === (int) $user->id
                || $module->advisors()->where('users.id', $user->id)->exists()),
            403,
            'You are not assigned to review this course.'
        );
    }
}
