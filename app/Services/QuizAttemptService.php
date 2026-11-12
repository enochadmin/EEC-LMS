<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Owns the lifecycle of one sitting of a quiz (R8).
 *
 * Rules enforced here, all server-side:
 *   - attempts_allowed (0 = unlimited) is a hard cap on *submitted* attempts
 *   - cooldown_minutes blocks a retake for a cooling-off window after a failure
 *   - time_limit_minutes sets a deadline when the sitting starts; the page
 *     counts down and submits automatically, and submit() still re-checks it
 *
 * An "open" attempt is one that has started but not been submitted. Reloading
 * the page resumes it and keeps the original deadline, so a refresh can never
 * hand out extra time.
 */
class QuizAttemptService
{
    /**
     * Returns a human-readable reason the learner may not sit the quiz, or
     * null when they are allowed to start / resume.
     */
    public function blockReason(Quiz $quiz, User $user): ?string
    {
        // An in-progress sitting always resumes, even if the cap is now reached.
        if ($this->openAttempt($quiz, $user)) {
            return null;
        }

        $submitted = $this->submittedAttempts($quiz, $user);

        if ($quiz->attempts_allowed > 0 && $submitted->count() >= $quiz->attempts_allowed) {
            return "You have used all {$quiz->attempts_allowed} attempt(s) for this quiz.";
        }

        if ($quiz->cooldown_minutes > 0 && $submitted->isNotEmpty()) {
            $last = $submitted->sortByDesc('submitted_at')->first();
            $endedAt = $last->submitted_at ?? $last->updated_at;

            if ($endedAt && $last->status === 'failed') {
                $availableAt = Carbon::parse($endedAt)->addMinutes($quiz->cooldown_minutes);

                if ($availableAt->isFuture()) {
                    return 'You can retake this quiz from '
                        . $availableAt->format('d M Y, H:i')
                        . ' (' . $availableAt->diffForHumans() . ').';
                }
            }
        }

        return null;
    }

    /**
     * Resume the open sitting, or start a new one.
     */
    public function start(Quiz $quiz, User $user): QuizAttempt
    {
        if ($existing = $this->openAttempt($quiz, $user)) {
            return $existing;
        }

        $lastNumber = (int) QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->max('attempt_number');

        $startedAt = now();

        return QuizAttempt::create([
            'user_id' => $user->id,
            'quiz_id' => $quiz->id,
            'score' => 0,
            'status' => 'failed',
            'attempt_number' => $lastNumber + 1,
            'started_at' => $startedAt,
            'expires_at' => $quiz->time_limit_minutes
                ? $startedAt->copy()->addMinutes($quiz->time_limit_minutes)
                : null,
        ]);
    }

    public function openAttempt(Quiz $quiz, User $user): ?QuizAttempt
    {
        return QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->whereNull('submitted_at')
            ->latest('id')
            ->first();
    }

    public function submittedAttempts(Quiz $quiz, User $user)
    {
        return QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->whereNotNull('submitted_at')
            ->get();
    }

    /**
     * Seconds left on a sitting, or null when there is no time limit.
     */
    public function secondsRemaining(?QuizAttempt $attempt): ?int
    {
        if (! $attempt || ! $attempt->expires_at) {
            return null;
        }

        return max(0, now()->diffInSeconds($attempt->expires_at, false));
    }

    /**
     * Close a sitting and store its result.
     */
    public function finish(QuizAttempt $attempt, float $score, bool $passed, bool $pendingReview = false): QuizAttempt
    {
        $status = $pendingReview ? 'pending_review' : ($passed ? 'passed' : 'failed');

        $attempt->update([
            'score' => $score,
            'status' => $status,
            'submitted_at' => now(),
        ]);

        return $attempt->refresh();
    }

    /**
     * Shuffle questions and/or options for display, per the quiz settings.
     * Order only affects presentation — grading is by question and option id.
     */
    public function applyShuffle(Quiz $quiz): Quiz
    {
        if ($quiz->shuffle_questions) {
            $quiz->setRelation('questions', $quiz->questions->shuffle()->values());
        }

        if ($quiz->shuffle_options) {
            $quiz->questions->each(function ($question) {
                $question->setRelation('options', $question->options->shuffle()->values());
            });
        }

        return $quiz;
    }

    /**
     * Evaluate a learner's current quiz score across both auto-graded MCQ
     * questions and manually graded short-answer questions.
     *
     * @return array{percentage: float, passed: bool, pending_grading_points: int}
     */
    public function evaluateScore(Quiz $quiz, User $user): array
    {
        $quiz->loadMissing('questions.options');

        $questionIds = $quiz->questions->pluck('id');
        $answers = \App\Models\UserAnswer::where('user_id', $user->id)
            ->whereIn('question_id', $questionIds)
            ->get()
            ->keyBy('question_id');

        $totalPoints = 0;
        $earnedPoints = 0;
        $pendingGradingPoints = 0;

        foreach ($quiz->questions as $question) {
            $points = max(0, (int) $question->points);
            $totalPoints += $points;
            $answer = $answers->get($question->id);

            if ($question->options->count() > 0) {
                $correctOption = $question->options->firstWhere('is_correct', true);
                if ($correctOption && $answer && $answer->selected_option_id !== null
                    && (int) $answer->selected_option_id === (int) $correctOption->id) {
                    $earnedPoints += $points;
                }
            } elseif ($answer && $answer->is_graded) {
                $earnedPoints += min(max(0, (int) ($answer->points_awarded ?? 0)), $points);
            } else {
                $pendingGradingPoints += $points;
            }
        }

        $percentage = $totalPoints > 0
            ? round(($earnedPoints / $totalPoints) * 100, 1)
            : ($pendingGradingPoints > 0 ? 0.0 : 100.0);

        $passed = $pendingGradingPoints === 0 && $percentage >= $quiz->passing_score;

        return [
            'percentage' => $percentage,
            'passed' => $passed,
            'pending_grading_points' => $pendingGradingPoints,
        ];
    }

    /**
     * Recompute the learner's latest submitted attempt after a short-answer
     * question is manually graded, and sync course progress.
     */
    public function syncAfterManualGrade(Quiz $quiz, User $user): ?QuizAttempt
    {
        $evaluation = $this->evaluateScore($quiz, $user);

        $attempt = QuizAttempt::where('user_id', $user->id)
            ->where('quiz_id', $quiz->id)
            ->whereNotNull('submitted_at')
            ->latest('submitted_at')
            ->latest('id')
            ->first();

        $pendingReview = $evaluation['pending_grading_points'] > 0;
        $status = $pendingReview ? 'pending_review' : ($evaluation['passed'] ? 'passed' : 'failed');

        if (! $attempt) {
            $attempt = $this->openAttempt($quiz, $user) ?? $this->start($quiz, $user);
            $attempt = $this->finish($attempt, $evaluation['percentage'], $evaluation['passed'], $pendingReview);
        } else {
            $attempt->update([
                'score' => $evaluation['percentage'],
                'status' => $status,
            ]);
            $attempt->refresh();
        }

        app(ProgressService::class)->recalculate($user->id, $quiz->training_module_id);

        return $attempt;
    }
}
