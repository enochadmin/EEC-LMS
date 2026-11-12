<?php

namespace App\Http\Controllers;

use App\Models\AssignedModule;
use App\Models\Lesson;
use App\Models\LessonTimeSession;
use App\Models\TrainingModule;
use App\Support\ModuleAccess;
use Illuminate\Http\Request;

/**
 * Automated lesson/course time-session tracking and instructor analytics.
 */
class LessonTimeSessionController extends Controller
{
    /**
     * Record or update an active lesson session ping from the learner player.
     */
    public function ping(Request $request)
    {
        $data = $request->validate([
            'training_module_id' => ['required', 'integer', 'exists:training_modules,id'],
            'lesson_id' => ['required', 'integer', 'exists:lessons,id'],
            'seconds' => ['nullable', 'integer', 'min:0', 'max:300'],
        ]);

        $user = $request->user();
        if (! $user->hasRole('learner') || $user->hasRole('admin')) {
            return response()->json(['tracked' => false], 202);
        }

        $isEnrolled = AssignedModule::where('user_id', $user->id)
            ->where('training_module_id', $data['training_module_id'])
            ->exists();

        if (! $isEnrolled) {
            return response()->json(['tracked' => false], 202);
        }

        $lesson = Lesson::where('id', $data['lesson_id'])
            ->where('training_module_id', $data['training_module_id'])
            ->first();

        if (! $lesson) {
            return response()->json(['tracked' => false], 202);
        }

        $session = LessonTimeSession::startOrResume($user->id, (int) $data['training_module_id'], $lesson->id);

        if (! empty($data['seconds'])) {
            LessonTimeSession::recordHeartbeat($user->id, (int) $data['training_module_id'], $lesson->id, (int) $data['seconds']);
            $session->refresh();
        }

        return response()->json([
            'tracked' => true,
            'session_id' => $session->id,
            'opened_at' => $session->opened_at?->toIso8601String(),
            'active_seconds' => $session->active_seconds,
        ]);
    }

    /**
     * Return per-lesson time-to-complete breakdown for a module (for instructors/admins).
     */
    public function moduleSummary(Request $request, TrainingModule $module)
    {
        abort_unless(
            ModuleAccess::canReviewModule($request->user(), (int) $module->id),
            403,
            'You are not assigned to review this course.'
        );

        $sessions = LessonTimeSession::query()
            ->with(['user:id,name,email', 'lesson:id,title,estimated_minutes'])
            ->where('training_module_id', $module->id)
            ->orderByDesc('opened_at')
            ->limit(200)
            ->get()
            ->map(function (LessonTimeSession $session) {
                return [
                    'id' => $session->id,
                    'learner' => $session->user?->name,
                    'lesson' => $session->lesson?->title,
                    'opened_at' => $session->opened_at?->toIso8601String(),
                    'submitted_at' => $session->submitted_at?->toIso8601String(),
                    'elapsed_seconds' => $session->elapsed_seconds,
                    'elapsed_human' => LessonTimeSession::formatDuration($session->elapsed_seconds),
                    'active_seconds' => $session->active_seconds,
                    'active_human' => LessonTimeSession::formatDuration($session->active_seconds),
                    'rush_flag' => $session->rush_flag,
                    'rush_reason' => $session->rush_reason,
                ];
            });

        return response()->json([
            'module_id' => $module->id,
            'sessions' => $sessions,
        ]);
    }
}
