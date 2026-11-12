<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonTimeSession extends Model
{
    use HasFactory;

    public const INSTANT_THRESHOLD_SECONDS = 30;
    public const MIN_ACTIVE_THRESHOLD_SECONDS = 20;

    protected $fillable = [
        'user_id',
        'training_module_id',
        'lesson_id',
        'opened_at',
        'last_heartbeat_at',
        'submitted_at',
        'active_seconds',
        'elapsed_seconds',
        'rush_flag',
        'rush_reason',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'submitted_at' => 'datetime',
        'active_seconds' => 'integer',
        'elapsed_seconds' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(TrainingModule::class, 'training_module_id');
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * Automatically open (or resume) an unsubmitted tracking session when a
     * learner opens a lesson page.
     */
    public static function startOrResume(int $userId, int $moduleId, int $lessonId): self
    {
        $openSession = static::where('user_id', $userId)
            ->where('lesson_id', $lessonId)
            ->whereNull('submitted_at')
            ->latest('opened_at')
            ->first();

        if ($openSession) {
            return $openSession;
        }

        return static::create([
            'user_id' => $userId,
            'training_module_id' => $moduleId,
            'lesson_id' => $lessonId,
            'opened_at' => now(),
            'last_heartbeat_at' => now(),
            'active_seconds' => 0,
        ]);
    }

    /**
     * Add active visible-tab seconds to the learner's current open session.
     */
    public static function recordHeartbeat(int $userId, int $moduleId, int $lessonId, int $seconds): void
    {
        if ($lessonId <= 0 || $seconds <= 0) {
            return;
        }

        $session = static::startOrResume($userId, $moduleId, $lessonId);
        $session->increment('active_seconds', $seconds);
        $session->forceFill(['last_heartbeat_at' => now()])->save();
    }

    /**
     * Finalize the open session when the learner clicks "Mark as completed"
     * and evaluate whether the lesson was completed suspiciously fast.
     */
    public static function finalizeOnSubmit(User $user, Lesson $lesson, int $clientActiveSeconds = 0): self
    {
        $now = now();
        $session = static::where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->whereNull('submitted_at')
            ->latest('opened_at')
            ->first();

        if (! $session) {
            $session = static::create([
                'user_id' => $user->id,
                'training_module_id' => $lesson->training_module_id,
                'lesson_id' => $lesson->id,
                'opened_at' => $now,
                'last_heartbeat_at' => $now,
                'active_seconds' => 0,
            ]);
        }

        $elapsedSeconds = max(0, (int) $session->opened_at->diffInSeconds($now));
        $cappedClientSeconds = max(0, min($clientActiveSeconds, $elapsedSeconds + 5));
        $activeSeconds = max((int) $session->active_seconds, $cappedClientSeconds);

        [$rushFlag, $rushReason] = static::evaluateRush($elapsedSeconds, $activeSeconds, (int) ($lesson->estimated_minutes ?? 0));

        $session->forceFill([
            'submitted_at' => $now,
            'elapsed_seconds' => $elapsedSeconds,
            'active_seconds' => $activeSeconds,
            'rush_flag' => $rushFlag,
            'rush_reason' => $rushReason,
        ])->save();

        return $session;
    }

    /**
     * Evaluate whether the open-to-submit duration indicates instant or rushed completion.
     *
     * @return array{0: string|null, 1: string|null}
     */
    public static function evaluateRush(int $elapsedSeconds, int $activeSeconds, int $estimatedMinutes = 0): array
    {
        if ($elapsedSeconds < self::INSTANT_THRESHOLD_SECONDS) {
            return [
                'instant',
                __('Opened and clicked Complete Lesson in :time (under 30 seconds).', [
                    'time' => static::formatDuration($elapsedSeconds),
                ]),
            ];
        }

        if ($estimatedMinutes > 0) {
            $minExpectedSeconds = max(60, (int) round($estimatedMinutes * 60 * 0.15));
            if ($elapsedSeconds < $minExpectedSeconds) {
                return [
                    'fast',
                    __('Completed in :time, well below the :est min estimated lesson duration.', [
                        'time' => static::formatDuration($elapsedSeconds),
                        'est' => $estimatedMinutes,
                    ]),
                ];
            }
        }

        if ($activeSeconds > 0 && $activeSeconds < self::MIN_ACTIVE_THRESHOLD_SECONDS) {
            return [
                'fast',
                __('Only :time of active viewing time was recorded before submission.', [
                    'time' => static::formatDuration($activeSeconds),
                ]),
            ];
        }

        return [null, null];
    }

    public static function formatDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }

        $seconds = max(0, $seconds);
        if ($seconds < 60) {
            return $seconds . 's';
        }

        $minutes = intdiv($seconds, 60);
        $remSeconds = $seconds % 60;
        if ($minutes < 60) {
            return $remSeconds > 0 ? "{$minutes}m {$remSeconds}s" : "{$minutes}m";
        }

        $hours = intdiv($minutes, 60);
        $remMinutes = $minutes % 60;

        return $remMinutes > 0 ? "{$hours}h {$remMinutes}m" : "{$hours}h";
    }
}
