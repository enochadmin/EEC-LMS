<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseAssignment extends Model
{
    protected $fillable = ['training_module_id', 'created_by', 'title', 'instructions', 'attachment_path', 'attachment_name', 'due_at', 'allowed_extensions', 'peer_review_enabled', 'peer_reviews_required'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'allowed_extensions' => 'array', 'peer_review_enabled' => 'boolean', 'peer_reviews_required' => 'integer'];
    }

    public function module() { return $this->belongsTo(TrainingModule::class, 'training_module_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function submissions() { return $this->hasMany(AssignmentSubmission::class); }
    public function discussions() { return $this->hasMany(AssignmentDiscussion::class); }
}
