# EEC LMS Project Tracking

This document serves as the central tracker for the issues identified in the [Code Review](./docs/CODE-REVIEW.md), [LMS Recommendations](./docs/LMS-RECOMMENDATIONS.md), and [SRS](./docs/SRS-EEC-LMS.md).

> **Last Updated:** 2026-12-07

## Phase 1: High Priority (P0) - Bug Fixes & Stability
- [x] **B1: Fix Lesson Approval Workflow** (`status` column, unified approval/rejection, progress sync)
- [x] **B2: Fix /admin/certificates 500 error** (destroy route & soft revocation)
- [x] **B3: Fix Certificate Visibility** (`issued_by` ownership & scoping)
- [x] **B4: Fix Rejection Dead-end** (resubmission after rejection)
- [x] **B5: Implement Learner Notifications for Decisions**
- [x] **Fix User-Visible Errors**:
    - [x] Import `User` in `AssignmentController`
    - [x] Create `quizzes/result.blade.php` view
    - [x] Fix `users/template` route order
    - [x] Render `session('error')` in app layout

## Phase 2: Progress Engine
- [x] **Implement ProgressService**: Centralized calculation formula
- [x] **Database Update**: `completed_quizzes`, `total_quizzes`, `computed_at` columns
- [x] **Hooks**: Recalculate progress on lesson/quiz/module mutations
- [x] **Backfill**: Command to recalculate existing records

## Phase 3: Role & Permission Hardening
- [x] **Role Middleware**: Applied to `my-progress`, `my-enrollments`, and quiz routes
- [x] **Visibility Guards**: Scoped learner/instructor/admin views & `ModuleAccess`
- [x] **Enrollment Guard**: Prevent non-learners from being assigned to modules
- [x] **Gate A & B Hardening** (`LIM-03`–`LIM-09`): Lesson approval scoping, written-only quiz attempt/grading sync, coursework completion gate, retake scoping & reset, legacy `AssignmentController::complete()` scoping
- [x] **Public `/register` Blocked** (`LIM-01` closed)

## Phase 4: Feature Enhancements & Recent Fixes
- [x] **Notification Service**: Centralized event-based triggers (Email + DB)
- [x] **Certificate Management**: Manual issue, branding, `/verify/{number}`, and soft revocation (`LIM-15` — preserves `revoked_at`, `revoked_by`, `revocation_reason`)
- [x] **Activity Logging**: Admin audit trail (`LogActivity`)
- [x] **Excel User Import (`LIM-10`)**: `.xlsx` template with `password` column and in-cell dropdowns for `role` and optional `department`; strict role & password validation on import
- [x] **Peer Review Mandatory & Non-Deadlock (`LIM-11`)**: Peer review auto-enforced when ticked on course creation, with instructor override to prevent stalled-peer deadlocks
- [x] **Branded Welcome & Login UI**: 3D animated official EEC logo on Welcome page (+ downloadable PNG/GIF screensaver assets) and consistent Login page styling

## Phase 5: UI/UX (Module Player & Builder)
- [x] **Module Syllabus & Coursework**: Navigation, state indicators, and threaded discussions
- [x] **Resume Point**: "Continue Learning" functionality
- [x] **Course Builder**: 3-step CSV course template builder & module/lesson/quiz management

---

## Remaining Tasks (Pre-Launch Backlog)
See [docs/REMAINING-TASKS.md](./docs/REMAINING-TASKS.md) for the full, prioritized checklist of remaining code, governance, and UAT/DevOps items (`LIM-02`, `LIM-12`–`LIM-14`, `LIM-16`–`LIM-20`, and UAT sign-off).
