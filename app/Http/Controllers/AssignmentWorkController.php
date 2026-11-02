<?php

namespace App\Http\Controllers;

use App\Models\AssignmentDiscussion;
use App\Models\AssignmentDiscussionComment;
use App\Models\AssignmentSubmission;
use App\Models\CourseAssignment;
use App\Models\PeerReview;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AssignmentWorkController extends Controller
{
    public function index(TrainingModule $module)
    {
        $user = auth()->user();
        abort_unless($user->can('assign modules') || $user->assignedModules()->where('training_module_id', $module->id)->exists(), 403);
        $module->setRelation('courseAssignments', $module->courseAssignments()->withCount('submissions')->latest()->get());
        return view('assignments.course-work', compact('module'));
    }

    public function store(Request $request, TrainingModule $module)
    {
        abort_unless($request->user()->can('assign modules'), 403);
        abort_unless($module->assignment_submission_required || $module->peer_feedback_required, 422, 'Enable assignment submissions or peer feedback for this course first.');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'], 'instructions' => ['nullable', 'string'],
            'due_at' => ['nullable', 'date'], 'peer_review_enabled' => ['nullable', 'boolean'],
            'peer_reviews_required' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);
        $data['created_by'] = $request->user()->id;
        $data['training_module_id'] = $module->id;
        $data['allowed_extensions'] = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        $data['peer_review_enabled'] = $request->boolean('peer_review_enabled') && $module->assignment_submission_required && $module->peer_feedback_required;
        $data['peer_reviews_required'] = $data['peer_review_enabled'] ? (int) ($data['peer_reviews_required'] ?? 1) : 0;
        CourseAssignment::create($data);
        return back()->with('status', 'Assignment created.');
    }

    public function show(CourseAssignment $assignment)
    {
        $user = auth()->user();
        $this->ensureEnrolled($user, $assignment);
        $submission = $assignment->submissions()->where('learner_id', $user->id)->with(['peerReviews.reviewer', 'discussions.comments.creator'])->first();
        $peerReviews = PeerReview::where('reviewer_id', $user->id)->whereHas('submission', fn ($q) => $q->where('course_assignment_id', $assignment->id))->with('submission.learner')->get();
        $discussions = $assignment->discussions()->where(function ($query) use ($submission) {
            $query->whereNull('assignment_submission_id');
            if ($submission) $query->orWhere('assignment_submission_id', $submission->id);
        })->with(['creator', 'comments.creator'])->latest()->get();
        return view('assignments.learner-work', compact('assignment', 'submission', 'peerReviews', 'discussions'));
    }

    public function submit(Request $request, CourseAssignment $assignment)
    {
        $user = $request->user();
        $this->ensureEnrolled($user, $assignment);
        abort_unless($assignment->module->assignment_submission_required, 403);
        $request->validate(['file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx', 'max:20480'], 'learner_note' => ['nullable', 'string', 'max:5000']]);
        $old = $assignment->submissions()->where('learner_id', $user->id)->first();
        if ($old) Storage::disk('local')->delete($old->file_path);
        if ($old) $old->peerReviews()->delete();
        $file = $request->file('file');
        $submission = $assignment->submissions()->updateOrCreate(['learner_id' => $user->id], [
            'file_path' => $file->store('assignment-submissions/' . $assignment->id, 'local'),
            'original_filename' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(), 'learner_note' => $request->input('learner_note'),
            'status' => 'submitted', 'result' => null, 'reviewed_by' => null, 'reviewed_at' => null,
        ]);
        if ($assignment->peer_review_enabled && $assignment->module->peer_feedback_required) {
            $reviewers = $assignment->module->assignments()->where('user_id', '!=', $user->id)
                ->inRandomOrder()->limit($assignment->peer_reviews_required)->pluck('user_id');
            foreach ($reviewers as $reviewerId) PeerReview::firstOrCreate(['assignment_submission_id' => $submission->id, 'reviewer_id' => $reviewerId]);
            if ($reviewers->isNotEmpty()) $submission->update(['status' => 'peer_review']);
        }
        return back()->with('status', 'Your assignment was submitted.');
    }

    public function reviewPeer(Request $request, PeerReview $peerReview)
    {
        abort_unless($peerReview->reviewer_id === $request->user()->id, 403);
        $this->ensureEnrolled($request->user(), $peerReview->submission->assignment);
        abort_unless($peerReview->submission->assignment->peer_review_enabled && $peerReview->submission->assignment->module->peer_feedback_required, 403);
        $data = $request->validate(['feedback' => ['required', 'string', 'min:5', 'max:5000']]);
        $peerReview->update(['feedback' => $data['feedback'], 'status' => 'submitted']);
        $submission = $peerReview->submission;
        if ($submission->peerReviews()->where('status', '!=', 'submitted')->doesntExist()) $submission->update(['status' => 'instructor_review']);
        return back()->with('status', 'Peer feedback submitted.');
    }

    public function discuss(Request $request, CourseAssignment $assignment)
    {
        $this->ensureEnrolled($request->user(), $assignment);
        abort_unless($assignment->module->peer_feedback_required, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000'], 'submission_id' => ['nullable', 'exists:assignment_submissions,id']]);
        if (!empty($data['submission_id'])) abort_unless(AssignmentSubmission::whereKey($data['submission_id'])->where('course_assignment_id', $assignment->id)->exists(), 404);
        AssignmentDiscussion::create(['course_assignment_id' => $assignment->id, 'assignment_submission_id' => $data['submission_id'] ?? null, 'created_by' => $request->user()->id, 'body' => $data['body']]);
        return back()->with('status', 'Discussion post added.');
    }

    public function comment(Request $request, AssignmentDiscussion $discussion)
    {
        $this->ensureEnrolled($request->user(), $discussion->assignment);
        abort_unless($discussion->assignment->module->peer_feedback_required, 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000'], 'parent_comment_id' => ['nullable', 'exists:assignment_discussion_comments,id']]);
        if (!empty($data['parent_comment_id'])) abort_unless(AssignmentDiscussionComment::whereKey($data['parent_comment_id'])->where('discussion_id', $discussion->id)->exists(), 404);
        AssignmentDiscussionComment::create(['discussion_id' => $discussion->id, 'created_by' => $request->user()->id, 'parent_comment_id' => $data['parent_comment_id'] ?? null, 'body' => $data['body']]);
        return back()->with('status', 'Comment added.');
    }

    public function instructorReview(CourseAssignment $assignment)
    {
        abort_unless(auth()->user()->can('assign modules'), 403);
        $assignment->load('module', 'submissions.learner', 'submissions.peerReviews.reviewer');
        return view('assignments.instructor-review', compact('assignment'));
    }

    public function grade(Request $request, AssignmentSubmission $submission)
    {
        abort_unless($request->user()->can('assign modules'), 403);
        $data = $request->validate(['result' => ['required', Rule::in(['pass', 'fail'])], 'instructor_feedback' => ['nullable', 'string', 'max:5000']]);
        $submission->update($data + ['status' => $data['result'] === 'pass' ? 'passed' : 'failed', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        return back()->with('status', 'Instructor result saved.');
    }

    public function moderatePeerReview(Request $request, PeerReview $peerReview)
    {
        abort_unless($request->user()->can('assign modules'), 403);
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])], 'instructor_note' => ['nullable', 'string', 'max:5000']]);
        $peerReview->update($data + ['reviewed_by_instructor' => $request->user()->id, 'instructor_reviewed_at' => now()]);
        return back()->with('status', 'Peer feedback review saved.');
    }

    public function download(AssignmentSubmission $submission)
    {
        abort_unless(auth()->user()->can('assign modules') || $submission->learner_id === auth()->id() || $submission->peerReviews()->where('reviewer_id', auth()->id())->exists(), 403);
        return Storage::disk('local')->download($submission->file_path, $submission->original_filename);
    }

    private function ensureEnrolled(User $user, CourseAssignment $assignment): void
    {
        abort_unless($user->assignedModules()->where('training_module_id', $assignment->training_module_id)->exists(), 403);
    }
}
