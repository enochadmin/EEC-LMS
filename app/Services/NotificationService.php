<?php

namespace App\Services;

use App\Models\AssignedModule;
use App\Models\Certificate;
use App\Models\AssignmentSubmission;
use App\Models\CourseAssignment;
use App\Models\LessonCompletion;
use App\Models\PeerReview;
use App\Models\ModuleCompletionApproval;
use App\Models\QuizAttempt;
use App\Models\RetakeRequest;
use App\Models\TrainingModule;
use App\Models\User;
use App\Notifications\WorkflowNotification;
use Illuminate\Database\QueryException;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Canonical notification delivery and workflow fan-out service.
 * Staff events resolve the assigning instructor, course creator, course
 * advisors, and every account with the admin role in one place.
 */
class NotificationService
{
    public function send(User $recipient, Notification $notification, ?string $eventKey = null): bool
    {
        if ($eventKey === null) {
            $recipient->notify($notification);

            return true;
        }

        try {
            return DB::transaction(function () use ($recipient, $notification, $eventKey) {
                $inserted = DB::table('workflow_notification_deliveries')->insertOrIgnore([
                    'user_id' => $recipient->id,
                    'event_key' => $eventKey,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($inserted === 0) {
                    return false;
                }

                $recipient->notify($notification);

                return true;
            });
        } catch (QueryException $exception) {
            if (DB::table('workflow_notification_deliveries')
                ->where('user_id', $recipient->id)
                ->where('event_key', $eventKey)
                ->exists()) {
                return false;
            }

            throw $exception;
        }
    }

    public function notify(
        User $recipient,
        string $type,
        string $message,
        ?string $url = null,
        array $meta = [],
        ?string $eventKey = null,
    ): bool {
        return $this->send($recipient, new WorkflowNotification($type, $message, $url, $meta), $eventKey);
    }

    public function enrollmentRequested(TrainingModule $module, User $learner): void
    {
        $this->sendWorkflow($learner, 'enrollment_request_received', "Your request to join '{$module->title}' was received.", route('modules.show', $module));
        $this->notifyStaff($module, null, 'enrollment_requested', "{$learner->name} requested enrollment in '{$module->title}'.", route('enrollment-approvals.index'), [
            'learner_id' => $learner->id, 'learner_name' => $learner->name,
        ]);
    }

    public function enrollmentDecided(
        TrainingModule $module,
        User $learner,
        bool $approved,
        ?AssignedModule $assignment = null,
        ?string $reason = null,
    ): void {
        $state = $approved ? 'approved' : 'rejected';
        $message = $approved
            ? "Your enrollment in '{$module->title}' was approved."
            : "Your enrollment in '{$module->title}' was declined." . ($reason ? " {$reason}" : '');
        $this->sendWorkflow($learner, 'enrollment_' . $state, $message, $approved ? route('modules.show', $module) : route('discover.index'));
        $this->notifyStaff($module, $assignment, 'enrollment_' . $state, "{$learner->name}'s enrollment in '{$module->title}' was {$state}.", route('modules.assign.index', $module), [
            'learner_id' => $learner->id, 'learner_name' => $learner->name,
        ]);
    }

    public function lessonSubmitted(LessonCompletion $completion): void
    {
        $completion->loadMissing(['user', 'lesson', 'module']);
        $module = $completion->module;
        $assignment = $this->learnerAssignment($module, $completion->user);
        $this->sendWorkflow($completion->user, 'lesson_submission_received', "Your lesson '{$completion->lesson->title}' was submitted for review.", route('modules.lessons.show', [$module, $completion->lesson]));
        $this->notifyStaff($module, $assignment, 'lesson_submitted', "{$completion->user->name} submitted '{$completion->lesson->title}' for review.", route('lesson-approvals.index'), [
            'lesson_completion_id' => $completion->id, 'learner_id' => $completion->user_id,
        ]);
    }

    public function lessonDecided(LessonCompletion $completion): void
    {
        $completion->loadMissing(['user', 'lesson', 'module']);
        $approved = $completion->status === 'approved';
        $message = $approved
            ? "Your completion of '{$completion->lesson->title}' was approved."
            : "Your completion of '{$completion->lesson->title}' was sent back: " . ($completion->rejection_reason ?: 'Please review the instructor feedback.');
        $this->sendWorkflow($completion->user, $approved ? 'lesson_approved' : 'lesson_rejected', $message, route('modules.lessons.show', [$completion->module, $completion->lesson]));
        $this->notifyStaff($completion->module, $this->learnerAssignment($completion->module, $completion->user), $approved ? 'lesson_approved' : 'lesson_rejected', "{$completion->user->name}'s submission for '{$completion->lesson->title}' was {$completion->status}.", route('lesson-approvals.index'), [
            'lesson_completion_id' => $completion->id, 'learner_id' => $completion->user_id,
        ]);
    }

    public function moduleSubmitted(ModuleCompletionApproval $approval): void
    {
        $approval->loadMissing(['learner', 'module']);
        $this->sendWorkflow($approval->learner, 'module_submission_received', "Your completion request for '{$approval->module->title}' was sent for review.", route('modules.show', $approval->module));
        $this->notifyStaff($approval->module, $this->learnerAssignment($approval->module, $approval->learner), 'module_submitted', "{$approval->learner->name} submitted '{$approval->module->title}' for completion review.", route('module-approvals.index'), [
            'module_completion_approval_id' => $approval->id, 'learner_id' => $approval->user_id,
        ]);
    }

    public function moduleDecided(ModuleCompletionApproval $approval): void
    {
        $approval->loadMissing(['learner', 'module']);
        $approved = $approval->status === 'approved';
        $message = $approved
            ? "Your completion of '{$approval->module->title}' was approved."
            : "Your completion of '{$approval->module->title}' was not approved: " . ($approval->notes ?: 'Please review the instructor feedback.');
        $this->sendWorkflow($approval->learner, $approved ? 'module_approved' : 'module_rejected', $message, $approved ? route('certificates.index') : route('modules.show', $approval->module));
        $this->notifyStaff($approval->module, $this->learnerAssignment($approval->module, $approval->learner), $approved ? 'module_approved' : 'module_rejected', "{$approval->learner->name}'s completion of '{$approval->module->title}' was {$approval->status}.", route('module-approvals.index'), [
            'module_completion_approval_id' => $approval->id, 'learner_id' => $approval->user_id,
        ]);
    }

    public function certificateIssued(Certificate $certificate): void
    {
        $certificate->loadMissing(['user', 'module']);
        $this->sendWorkflow($certificate->user, 'certificate_issued', "You have been issued a certificate for '{$certificate->module->title}'.", route('certificates.index'), [
            'certificate_id' => $certificate->id, 'module_id' => $certificate->training_module_id,
        ]);
        $this->notifyStaff($certificate->module, $this->learnerAssignment($certificate->module, $certificate->user), 'certificate_issued', "{$certificate->user->name} was issued a certificate for '{$certificate->module->title}'.", route('admin.certificates.index'), [
            'certificate_id' => $certificate->id, 'learner_id' => $certificate->user_id,
        ]);
    }

    public function certificateRevoked(Certificate $certificate): void
    {
        $certificate->loadMissing(['user', 'module']);
        $this->sendWorkflow($certificate->user, 'certificate_revoked', "Your certificate for '{$certificate->module->title}' has been revoked.", route('certificates.index'), [
            'certificate_id' => $certificate->id, 'module_id' => $certificate->training_module_id,
        ]);
        $this->notifyStaff($certificate->module, $this->learnerAssignment($certificate->module, $certificate->user), 'certificate_revoked', "{$certificate->user->name}'s certificate for '{$certificate->module->title}' was revoked.", route('admin.certificates.index'), [
            'certificate_id' => $certificate->id, 'learner_id' => $certificate->user_id,
        ]);
    }

    public function quizAttempted(QuizAttempt $attempt): void
    {
        $attempt->loadMissing(['user', 'quiz.module']);
        $module = $attempt->quiz->module;
        $assignment = $this->learnerAssignment($module, $attempt->user);
        $message = "{$attempt->user->name} {$attempt->status} quiz '{$attempt->quiz->title}' with {$attempt->score}%.";
        $this->sendWorkflow($attempt->user, 'quiz_attempt', "You {$attempt->status} '{$attempt->quiz->title}' with {$attempt->score}%.", route('quizzes.results', $attempt->quiz_id), [
            'quiz_id' => $attempt->quiz_id, 'score' => $attempt->score, 'status' => $attempt->status,
        ]);
        $this->notifyStaff($module, $assignment, 'quiz_attempt', $message, route('quizzes.results', $attempt->quiz_id), [
            'quiz_id' => $attempt->quiz_id, 'learner_id' => $attempt->user_id, 'score' => $attempt->score, 'status' => $attempt->status,
        ]);
    }

    public function retakeRequested(RetakeRequest $retakeRequest): void
    {
        $retakeRequest->loadMissing(['user', 'requestable']);
        $module = $this->moduleForRetake($retakeRequest);
        if (! $module) return;

        $item = $retakeRequest->requestable;
        $itemTitle = $item->title ?? 'learning activity';
        $this->sendWorkflow($retakeRequest->user, 'retake_request_received', "Your request to retake '{$itemTitle}' was sent for review.", route('my.progress'));
        $this->notifyStaff($module, $this->learnerAssignment($module, $retakeRequest->user), 'retake_request', "{$retakeRequest->user->name} requested a retake for '{$itemTitle}'.", route('retake-requests.index'), [
            'request_id' => $retakeRequest->id, 'learner_id' => $retakeRequest->user_id,
        ]);
    }

    public function retakeDecided(RetakeRequest $retakeRequest): void
    {
        $retakeRequest->loadMissing(['user', 'requestable']);
        $module = $this->moduleForRetake($retakeRequest);
        if (! $module) return;

        $item = $retakeRequest->requestable;
        $itemTitle = $item->title ?? 'learning activity';
        $this->sendWorkflow($retakeRequest->user, 'retake_response', "Your retake request for '{$itemTitle}' was {$retakeRequest->status}.", route('my.progress'), [
            'request_id' => $retakeRequest->id, 'status' => $retakeRequest->status,
        ]);
        $this->notifyStaff($module, $this->learnerAssignment($module, $retakeRequest->user), 'retake_response', "{$retakeRequest->user->name}'s retake request for '{$itemTitle}' was {$retakeRequest->status}.", route('retake-requests.index'), [
            'request_id' => $retakeRequest->id, 'learner_id' => $retakeRequest->user_id,
        ]);
    }

    public function assignmentPublished(CourseAssignment $assignment): void
    {
        $assignment->loadMissing('module');
        foreach ($assignment->module->assignments()->with('user')->get()->pluck('user')->filter() as $learner) {
            $this->sendWorkflow($learner, 'assignment_published', "A new assignment, '{$assignment->title}', is available in '{$assignment->module->title}'.", route('coursework.show', $assignment), [
                'assignment_id' => $assignment->id, 'module_id' => $assignment->training_module_id,
            ]);
        }
        $this->notifyStaff($assignment->module, null, 'assignment_published', "Assignment '{$assignment->title}' was published for '{$assignment->module->title}'.", route('coursework.review', $assignment), [
            'assignment_id' => $assignment->id,
        ]);
    }

    public function assignmentSubmissionReceived(AssignmentSubmission $submission, bool $awaitingPeerFeedback = false): void
    {
        $submission->loadMissing(['learner', 'assignment.module']);
        $assignment = $submission->assignment;
        $this->sendWorkflow($submission->learner, 'assignment_submission_received', "Your submission for '{$assignment->title}' was received.", route('coursework.show', $assignment), [
            'assignment_id' => $assignment->id, 'submission_id' => $submission->id,
        ]);
        if (! $awaitingPeerFeedback) {
            $this->notifyStaff($assignment->module, $this->learnerAssignment($assignment->module, $submission->learner), 'assignment_submitted', "{$submission->learner->name} submitted work for '{$assignment->title}'.", route('coursework.review', $assignment), [
                'assignment_id' => $assignment->id, 'submission_id' => $submission->id,
            ]);
        }
    }

    public function peerReviewRequested(PeerReview $peerReview): void
    {
        $peerReview->loadMissing(['reviewer', 'submission.assignment']);
        $assignment = $peerReview->submission->assignment;
        $this->sendWorkflow($peerReview->reviewer, 'peer_review_requested', "You have been asked to review a peer's submission for '{$assignment->title}'.", route('coursework.show', $assignment), [
            'assignment_id' => $assignment->id, 'submission_id' => $peerReview->assignment_submission_id,
        ]);
    }

    public function peerFeedbackSubmitted(PeerReview $peerReview): void
    {
        $peerReview->loadMissing(['submission.learner', 'submission.assignment.module']);
        $submission = $peerReview->submission;
        $assignment = $submission->assignment;
        $this->sendWorkflow($submission->learner, 'peer_feedback_received', "A peer submitted feedback on your '{$assignment->title}' assignment.", route('coursework.show', $assignment), [
            'assignment_id' => $assignment->id, 'submission_id' => $submission->id,
        ]);
        if ($submission->peerReviews()->where('status', '!=', 'submitted')->doesntExist()) {
            $submission->update(['status' => 'instructor_review']);
            $this->notifyStaff($assignment->module, $this->learnerAssignment($assignment->module, $submission->learner), 'peer_reviews_completed', "Peer feedback is complete for '{$assignment->title}'; the submission is ready for your review.", route('coursework.review', $assignment), [
                'assignment_id' => $assignment->id, 'submission_id' => $submission->id,
            ]);
        }
    }

    public function peerFeedbackModerated(PeerReview $peerReview): void
    {
        $peerReview->loadMissing(['submission.learner', 'submission.assignment']);
        $submission = $peerReview->submission;
        $this->sendWorkflow($submission->learner, 'peer_feedback_moderated', "Instructor review of peer feedback on '{$submission->assignment->title}' is complete.", route('coursework.show', $submission->assignment), [
            'assignment_id' => $submission->course_assignment_id, 'submission_id' => $submission->id,
        ]);
    }

    public function assignmentGraded(AssignmentSubmission $submission): void
    {
        $submission->loadMissing(['learner', 'assignment']);
        $this->sendWorkflow($submission->learner, 'assignment_result', "Your '{$submission->assignment->title}' assignment was marked " . strtoupper($submission->result) . '.', route('coursework.show', $submission->assignment), [
            'assignment_id' => $submission->course_assignment_id, 'submission_id' => $submission->id, 'result' => $submission->result,
        ]);
    }

    /** @return Collection<int, User> */
    public function staffRecipients(TrainingModule $module, ?AssignedModule $assignment = null): Collection
    {
        $module->loadMissing(['creator', 'advisors']);
        $assignment?->loadMissing('assigner');

        return collect([$assignment?->assigner, $module->creator])
            ->merge($module->advisors)
            ->merge(User::role('admin')->get())
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id')
            ->values();
    }

    /** @return Collection<int, User> */
    public function courseInstructors(AssignedModule $assignment): Collection
    {
        $assignment->loadMissing(['assigner', 'module.creator', 'module.advisors']);

        return collect([$assignment->assigner])
            ->merge($assignment->module ? $this->moduleInstructors($assignment->module) : collect())
            ->filter(fn ($user) => $user instanceof User && $user->hasAnyRole(['instructor', 'instructor_manager']))
            ->unique('id')
            ->values();
    }

    /** @return Collection<int, User> */
    public function moduleInstructors(TrainingModule $module): Collection
    {
        $module->loadMissing(['creator', 'advisors']);

        return collect([$module->creator, ...$module->advisors->all()])
            ->filter(fn ($user) => $user instanceof User && $user->hasAnyRole(['instructor', 'instructor_manager']))
            ->unique('id')
            ->values();
    }

    public function primaryModuleReviewer(TrainingModule $module): ?User
    {
        $module->loadMissing(['creator', 'advisors']);
        $candidates = collect([$module->creator, ...$module->advisors->all()])->filter(fn ($user) => $user instanceof User)->unique('id');

        return $candidates->first(fn (User $user) => $user->hasAnyRole(['instructor', 'instructor_manager']))
            ?? $candidates->first(fn (User $user) => $user->hasRole('admin'));
    }

    public function primaryCourseReviewer(AssignedModule $assignment): ?User
    {
        $assignment->loadMissing(['assigner', 'module.creator', 'module.advisors']);
        $candidates = collect([$assignment->assigner])
            ->merge($assignment->module ? collect([$this->primaryModuleReviewer($assignment->module)]) : collect())
            ->filter(fn ($user) => $user instanceof User)
            ->unique('id');

        return $candidates->first(fn (User $user) => $user->hasAnyRole(['instructor', 'instructor_manager']))
            ?? $candidates->first(fn (User $user) => $user->hasRole('admin'));
    }

    public function learnerManagers(User $learner, ?AssignedModule $assignment = null): Collection
    {
        $learner->loadMissing('manager', 'department.head');

        return collect([$learner->manager, $learner->department?->head, $assignment?->module?->department?->head])
            ->filter(fn ($user) => $user instanceof User && $user->id !== $learner->id)
            ->unique('id')
            ->values();
    }

    public function admins(): Collection
    {
        return User::role('admin')->get()->unique('id')->values();
    }

    private function notifyStaff(TrainingModule $module, ?AssignedModule $assignment, string $type, string $message, ?string $url, array $meta = []): void
    {
        foreach ($this->staffRecipients($module, $assignment) as $recipient) {
            $this->sendWorkflow($recipient, $type, $message, $url, $meta);
        }
    }

    private function sendWorkflow(User $recipient, string $type, string $message, ?string $url, array $meta = []): void
    {
        $this->send($recipient, new WorkflowNotification($type, $message, $url, $meta, true));
    }

    private function learnerAssignment(TrainingModule $module, User $learner): ?AssignedModule
    {
        return AssignedModule::with('assigner')
            ->where('training_module_id', $module->id)
            ->where('user_id', $learner->id)
            ->first();
    }

    private function moduleForRetake(RetakeRequest $retakeRequest): ?TrainingModule
    {
        $item = $retakeRequest->requestable;

        return match (true) {
            $item instanceof TrainingModule => $item,
            $item instanceof \App\Models\Lesson, $item instanceof \App\Models\Quiz => $item->module,
            default => null,
        };
    }
}

