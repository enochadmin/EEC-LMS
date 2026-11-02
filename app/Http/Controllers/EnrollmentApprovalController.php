<?php

namespace App\Http\Controllers;

use App\Models\AssignedModule;
use App\Models\EnrollmentRequest;
use App\Models\TrainingModule;
use App\Services\PrerequisiteService;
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
     * List pending enrollment approval requests for the current approver.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');

        $query = EnrollmentRequest::with(['user', 'module.creator'])
            ->where('status', 'pending')
            ->latest();

        if (! $isAdmin) {
            // Course creators and instructors assigned to the course review it.
            $query->whereHas('module', function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhereHas('advisors', fn ($advisorQuery) => $advisorQuery->where('users.id', $user->id));
            });
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('module', function ($mq) use ($search) {
                    $mq->where('title', 'like', "%{$search}%");
                });
            });
        }

        $requests = $query->paginate(20)->appends(['search' => $search ?? null]);

        // Show the approver, up front, which requests cannot be approved yet
        // because the learner has not finished the prerequisite course.
        $prerequisites = app(PrerequisiteService::class);
        $missingPrerequisites = $requests->getCollection()
            ->mapWithKeys(function (EnrollmentRequest $requestItem) use ($prerequisites) {
                // A deleted module or user leaves nothing to check.
                return [
                    $requestItem->id => ($requestItem->user && $requestItem->module)
                        ? $prerequisites->missingFor($requestItem->user, $requestItem->module)
                        : collect(),
                ];
            });

        return view('enrollment_approvals.index', compact('requests', 'isAdmin', 'missingPrerequisites'));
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
            $enrollmentRequest->update(['status' => 'rejected']);

            app(\App\Services\WorkflowNotificationService::class)->send($enrollmentRequest->user, new \App\Notifications\WorkflowNotification(
                type: 'enrollment_rejected',
                message: "Your enrollment in '{$module->title}' was declined: "
                    . $prerequisites->blockMessage($missing),
                url: route('discover.index'),
            ));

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

        app(\App\Services\WorkflowNotificationService::class)->send($assignment->user, new \App\Notifications\WorkflowNotification(
            type: 'enrollment_approved',
            message: "Your enrollment in '{$module->title}' was approved.",
            url: route('modules.show', $module),
        ));

        $enrollmentRequest->update(['status' => 'approved']);

        return redirect()->back()->with('status', 'Enrollment request approved.');
    }

    /**
     * Reject a pending enrollment.
     */
    public function reject(Request $request, EnrollmentRequest $enrollmentRequest)
    {
        $this->authorizeReviewer($request, $enrollmentRequest);

        if ($enrollmentRequest->status !== 'pending') {
            return redirect()->back()->with('status', 'This enrollment request has already been processed.');
        }

        $enrollmentRequest->update(['status' => 'rejected']);

        return redirect()->back()->with('status', 'Enrollment request rejected.');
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


