<?php

namespace App\Http\Controllers;

use App\Models\AssignedModule;
use App\Models\ModuleCompletionApproval;
use App\Models\TrainingModule;
use App\Services\CertificateService;
use App\Services\NotificationService;
use App\Services\ProgressService;
use App\Support\ModuleAccess;
use Illuminate\Http\Request;

class ModuleCompletionApprovalController extends Controller
{
    public function __construct()
    {
        // Instructors/managers who can assign modules or issue certificates can approve completions
        $this->middleware('permission:assign modules|issue certificates|manage users')->only(['index', 'approve', 'reject']);
        // Learners can submit their own completion request
        $this->middleware('role:learner')->only(['request']);
    }

    /**
     * Learner requests module completion approval after finishing every task.
     */
    public function request(Request $request, TrainingModule $module)
    {
        $user = $request->user();

        abort_unless($user->hasRole('learner') && ! $user->hasRole('admin'), 403);

        $assignment = AssignedModule::where('training_module_id', $module->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $assignment) {
            return redirect()->back()->with('error', 'You are not enrolled in this module.');
        }

        // Gate on the task-based calculation, not a lesson/quiz split.
        $summary = app(ProgressService::class)->summary($user->id, $module->id);

        if ($summary['total_tasks'] === 0 && ! $module->assignment_submission_required) {
            return redirect()->back()->with('error', 'This module has no lessons or quizzes yet.');
        }

        if ($summary['completed_tasks'] < $summary['total_tasks']) {
            return redirect()->back()->with(
                'error',
                "You still have {$summary['remaining_tasks']} task(s) to finish: "
                . "{$summary['completed_lessons']}/{$summary['total_lessons']} lessons approved, "
                . "{$summary['completed_quizzes']}/{$summary['total_quizzes']} quizzes passed."
            );
        }

        $unfinishedAssignments = $module->unfinishedRequiredAssignmentTitles($user->id);

        if ($unfinishedAssignments === null) {
            return redirect()->back()->with('error', 'The instructor has enabled required assignments but has not published an assignment yet.');
        }

        if ($unfinishedAssignments !== []) {
            return redirect()->back()->with('error', 'Pass all required assignments before requesting course completion: '
                . implode(', ', $unfinishedAssignments) . '.');
        }

        $approval = ModuleCompletionApproval::firstOrNew([
            'training_module_id' => $module->id,
            'user_id' => $user->id,
        ]);

        if ($approval->exists && $approval->status === 'approved') {
            return redirect()->back()->with('status', 'This module has already been approved and completed.');
        }

        if ($approval->exists && $approval->status === 'pending') {
            return redirect()->back()->with('status', 'You already have a pending completion request for this module.');
        }

        // New request, or a fresh attempt after a rejection.
        $approval->status = 'pending';
        $approval->approved_by = null;
        $approval->approved_at = null;
        $approval->notes = null;
        $approval->save();

        app(NotificationService::class)->moduleSubmitted($approval);

        return redirect()->back()->with('status', 'Module completion request submitted. Waiting for instructor approval.');
    }

    /**
     * Course completion requests, on the shared approval screen. Scoped to the
     * courses the reviewer manages; admins see everything.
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
            'this_week' => $this->scoped($user, $isAdmin)->where('approved_at', '>=', now()->startOfWeek())->count(),
        ];

        $approvals = $this->scoped($user, $isAdmin)
            ->with(['module.category', 'learner.department', 'approver'])
            ->where('status', $status)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($matching) use ($search) {
                    $matching->whereHas('learner', function ($learner) use ($search) {
                        $learner->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('module', fn ($module) => $module->where('title', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->appends(['status' => $status, 'search' => $search ?: null]);

        $items = $approvals->through(function (ModuleCompletionApproval $approval) use ($isAdmin) {
            $isPending = $approval->status === 'pending';
            $progress = \App\Models\ModuleProgress::where('training_module_id', $approval->training_module_id)
                ->where('user_id', $approval->user_id)
                ->first();

            return [
                'name' => $approval->learner?->name ?? __('Removed learner'),
                'kind' => __('Course completion'),
                'target' => $approval->module?->title ?? __('Course removed'),
                'source' => $approval->module?->category?->name,
                'detail' => $progress
                    ? __(':value% of the course completed', ['value' => rtrim(rtrim(number_format((float) $progress->percentage, 1), '0'), '.')])
                    : null,
                'meta' => [
                    ['label' => __('Requested'), 'value' => $approval->created_at?->format('j M Y, H:i')],
                    ['label' => __('Department'), 'value' => $approval->learner?->department?->name ?? __('—')],
                ],
                'warning' => null,
                'status' => $approval->status,
                'decided_at' => $approval->approved_at,
                'decided_by' => $approval->approver?->name,
                'reason' => $approval->notes,
                'approve' => $isPending ? ['url' => route('module-approvals.approve', $approval), 'method' => 'PATCH'] : null,
                'reject' => $isPending ? ['url' => route('module-approvals.reject', $approval), 'method' => 'PATCH'] : null,
                'approve_fields' => $isPending
                    ? [[
                        'name' => 'valid_until',
                        'label' => __('Certificate valid until (optional)'),
                        'type' => 'date',
                    ]]
                    : [],
            ];
        });

        return view('approvals.index', [
            'pageTitle' => __('Completion approvals'),
            'pageSubtitle' => $isAdmin
                ? __('Learners who finished every task and are waiting for a sign-off.')
                : __('Sign-offs waiting on the courses you manage.'),
            'eyebrow' => __('Approvals'),
            'routeName' => 'module-approvals.index',
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
            'items' => $items,
            'canDecide' => true,
            'emptyTitle' => $status === 'pending' ? __('Nothing waiting for sign-off') : __('Nothing here'),
            'emptyHint' => $status === 'pending'
                ? __('Completion requests appear here once a learner finishes every task.')
                : __('Past decisions stay here as history.'),
        ]);
    }

    /**
     * Admin sees every course; a reviewer only the ones they manage.
     */
    private function scoped($user, bool $isAdmin)
    {
        $query = ModuleCompletionApproval::query();

        if (! $isAdmin) {
            $query->whereIn(
                'training_module_id',
                app(\App\Services\InstructorInsightsService::class)->managedModuleIds($user)
            );
        }

        return $query;
    }

    /**
     * Approve a completion, mark the assignment completed and issue the certificate.
     */
    public function approve(Request $request, ModuleCompletionApproval $approval)
    {
        $this->authorizeReviewer($request, $approval);

        if ($approval->status !== 'pending') {
            return redirect()->back()->with('status', 'This approval request has already been processed.');
        }

        $data = $request->validate([
            'valid_until' => ['nullable', 'date', 'after:today'],
        ]);

        $approval->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $module = $approval->module;
        $learner = $approval->learner;

        AssignedModule::where('training_module_id', $module->id)
            ->where('user_id', $learner->id)
            ->update(['status' => 'completed']);

        // Recalculate from tasks, then treat approval as the final state.
        $progress = app(ProgressService::class)->recalculate($learner->id, $module->id);

        if ((float) $progress->percentage < 100) {
            $progress->percentage = 100;
            $progress->save();
        }

        app(CertificateService::class)->issue(
            $learner,
            $module,
            $request->user()->id,
            filled($data['valid_until'] ?? null) ? \Illuminate\Support\Carbon::parse($data['valid_until']) : null,
        );

        app(NotificationService::class)->moduleDecided($approval);

        return redirect()->back()->with('status', 'Module completion approved and certificate issued.');
    }

    /**
     * Reject a completion request. A reason is required so the learner knows
     * what to fix before requesting again.
     */
    public function reject(Request $request, ModuleCompletionApproval $approval)
    {
        $this->authorizeReviewer($request, $approval);

        if ($approval->status !== 'pending') {
            return redirect()->back()->with('status', 'This approval request has already been processed.');
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Please give the learner a reason for the rejection.',
        ]);

        $approval->update([
            'status' => 'rejected',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'notes' => $data['reason'],
        ]);

        app(NotificationService::class)->moduleDecided($approval);

        return redirect()->back()->with('status', 'Module completion request rejected. The learner has been notified.');
    }

    /**
     * A reviewer may only decide on courses they manage unless they are an admin.
     */
    private function authorizeReviewer(Request $request, ModuleCompletionApproval $approval): void
    {
        $user = $request->user();

        if ($user->hasRole('admin')) {
            return;
        }

        abort_unless(
            in_array((int) $approval->training_module_id, app(\App\Services\InstructorInsightsService::class)->managedModuleIds($user), true),
            403,
            'You are not assigned to review this course.'
        );
    }
}
