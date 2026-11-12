<?php

namespace App\Models;

use App\Models\Concerns\HasMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingModule extends Model
{
    use HasFactory;
    use HasMedia;

    protected function casts(): array
    {
        return ['peer_feedback_required' => 'boolean', 'assignment_submission_required' => 'boolean'];
    }

    protected $fillable = [
        'title',
        'category_id',
        'department_id',
        'description',
        'training_topics',
        'learning_outcomes',
        'methodology',
        'target_audience',
        'modality',
        'start_date_description',
        'difficulty_level',
        'certificate_description',
        'provider_name',
        'duration_minutes',
        'created_by',
        'status',
        'course_type',
        'pdf_file_path',
        'video_file_path',
        'youtube_link',
        'peer_feedback_required',
        'assignment_submission_required',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class);
    }

    public function assignments()
    {
        return $this->hasMany(AssignedModule::class);
    }

    public function courseAssignments()
    {
        return $this->hasMany(CourseAssignment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Courses that must be completed before a learner may enrol in this one.
     */
    public function prerequisites()
    {
        return $this->belongsToMany(
            TrainingModule::class,
            'module_prerequisites',
            'training_module_id',
            'prerequisite_module_id'
        )->withTimestamps();
    }

    public function dependents()
    {
        return $this->belongsToMany(
            TrainingModule::class,
            'module_prerequisites',
            'prerequisite_module_id',
            'training_module_id'
        )->withTimestamps();
    }

    public function hasPrerequisites(): bool
    {
        return $this->prerequisites()->exists();
    }

    /**
     * Instructors a learner can turn to for this course. Any number per module;
     * `assigned_by` records who put them there (self, or an instructor manager).
     */
    public function advisors()
    {
        return $this->belongsToMany(User::class, 'module_advisors')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    /**
     * The department a report should attribute this course to: its own
     * department, falling back to the creator's for older courses.
     */
    public function getReportingDepartmentAttribute(): ?Department
    {
        return $this->department ?? $this->creator?->department;
    }

    /**
     * Return titles of required coursework assignments not yet passed by the learner,
     * or null when required assignments are enabled but none have been published.
     *
     * @return array<int, string>|null
     */
    public function unfinishedRequiredAssignmentTitles(int $userId): ?array
    {
        if (! $this->assignment_submission_required) {
            return [];
        }

        $assignments = $this->courseAssignments()
            ->with(['submissions' => fn ($query) => $query->where('learner_id', $userId)])
            ->get();

        if ($assignments->isEmpty()) {
            return null;
        }

        return $assignments
            ->filter(function (CourseAssignment $courseAssignment) {
                $submission = $courseAssignment->submissions->first();

                return ! $submission || $submission->result !== 'pass';
            })
            ->pluck('title')
            ->all();
    }
}
