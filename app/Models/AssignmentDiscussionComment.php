<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentDiscussionComment extends Model
{
    protected $fillable = ['discussion_id', 'created_by', 'parent_comment_id', 'body', 'moderated_by', 'moderated_at', 'moderation_note'];
    protected function casts(): array { return ['moderated_at' => 'datetime']; }
    public function discussion() { return $this->belongsTo(AssignmentDiscussion::class, 'discussion_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function parent() { return $this->belongsTo(self::class, 'parent_comment_id'); }
    public function replies() { return $this->hasMany(self::class, 'parent_comment_id'); }
    public function moderator() { return $this->belongsTo(User::class, 'moderated_by'); }
}
