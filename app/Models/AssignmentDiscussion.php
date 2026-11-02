<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentDiscussion extends Model
{
    protected $fillable = ['course_assignment_id', 'assignment_submission_id', 'created_by', 'title', 'body', 'is_instructor_only'];
    protected function casts(): array { return ['is_instructor_only' => 'boolean']; }
    public function assignment() { return $this->belongsTo(CourseAssignment::class, 'course_assignment_id'); }
    public function submission() { return $this->belongsTo(AssignmentSubmission::class, 'assignment_submission_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function comments() { return $this->hasMany(AssignmentDiscussionComment::class, 'discussion_id'); }
}
