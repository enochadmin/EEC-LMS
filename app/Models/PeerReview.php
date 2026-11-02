<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeerReview extends Model
{
    protected $fillable = ['assignment_submission_id', 'reviewer_id', 'status', 'feedback', 'reviewed_by_instructor', 'instructor_note', 'instructor_reviewed_at'];
    protected function casts(): array { return ['instructor_reviewed_at' => 'datetime']; }
    public function submission() { return $this->belongsTo(AssignmentSubmission::class, 'assignment_submission_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
    public function instructorReviewer() { return $this->belongsTo(User::class, 'reviewed_by_instructor'); }
}
