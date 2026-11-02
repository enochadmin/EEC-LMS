<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentSubmission extends Model
{
    protected $fillable = ['course_assignment_id', 'learner_id', 'file_path', 'original_filename', 'mime_type', 'file_size', 'learner_note', 'status', 'reviewed_by', 'result', 'instructor_feedback', 'reviewed_at'];

    protected function casts(): array { return ['file_size' => 'integer', 'reviewed_at' => 'datetime']; }
    public function assignment() { return $this->belongsTo(CourseAssignment::class, 'course_assignment_id'); }
    public function learner() { return $this->belongsTo(User::class, 'learner_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function peerReviews() { return $this->hasMany(PeerReview::class); }
    public function discussions() { return $this->hasMany(AssignmentDiscussion::class); }
}
