<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;
    use HasMedia;

    protected $fillable = [
        'training_module_id',
        'created_by',
        'title',
        'content',
        'video_path', // For MP4 files
        'attachment_path',
        'pdf_file_path',
        'youtube_link',
        'youtube_links',
        'order',
        'estimated_minutes',
    ];

    public function module()
    {
        return $this->belongsTo(TrainingModule::class, 'training_module_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Who may change this lesson.
     *
     * Admins anywhere. Otherwise the author, the course author for lessons that
     * predate authorship tracking, and any advisor the manager put on the
     * course. Managing the course alone is not enough — a lesson written by a
     * colleague stays read-only.
     */
    public function canBeEditedBy(User $user): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if (! $user->hasAnyRole(['instructor', 'instructor_manager'])) {
            return false;
        }

        if ((int) $this->created_by === (int) $user->id) {
            return true;
        }

        $module = $this->module;

        if (! $module) {
            return false;
        }

        if ($this->created_by === null && (int) $module->created_by === (int) $user->id) {
            return true;
        }

        return $module->advisors()->whereKey($user->id)->exists();
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }
}

