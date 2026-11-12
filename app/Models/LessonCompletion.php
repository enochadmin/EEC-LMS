<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonCompletion extends Model
{
    use HasFactory;

    protected $table = 'lesson_completions';

    protected $fillable = [
        'user_id',
        'training_module_id',
        'lesson_id',
        'status',
        'first_opened_at',
        'submitted_at',
        'elapsed_seconds',
        'active_seconds',
        'rush_flag',
        'rush_reason',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'first_opened_at' => 'datetime',
        'submitted_at' => 'datetime',
        'elapsed_seconds' => 'integer',
        'active_seconds' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(TrainingModule::class, 'training_module_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}