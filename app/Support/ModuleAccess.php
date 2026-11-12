<?php

namespace App\Support;

use App\Models\TrainingModule;
use App\Models\User;
use App\Services\InstructorInsightsService;

class ModuleAccess
{
    /** Admins can manage all courses; instructors and managers only manage their own. */
    public static function canManage(User $user, TrainingModule $module): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return $user->hasAnyRole(['instructor', 'instructor_manager'])
            && (int) $module->created_by === (int) $user->id;
    }

    public static function canAssignLearners(User $user, TrainingModule $module): bool
    {
        return $user->can('assign modules') && self::canManage($user, $module);
    }

    /** Admins review any course; staff review courses they created, advise, or assigned learners into. */
    public static function canReviewModule(User $user, int $moduleId): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return in_array($moduleId, app(InstructorInsightsService::class)->managedModuleIds($user), true);
    }
}
