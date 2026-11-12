# EEC LMS Project Tracking

This document serves as the central tracker for the issues identified in the [Code Review](./docs/CODE-REVIEW.md) and [LMS Recommendations](./docs/LMS-RECOMMENDATIONS.md).

## Phase 1: High Priority (P0) - Bug Fixes & Stability
- [ ] **B1: Fix Lesson Approval Workflow** (status column missing in fillable/migration)
- [ ] **B2: Fix /admin/certificates 500 error** (missing destroy route)
- [ ] **B3: Fix Certificate Visibility** (add `issued_by` logic)
- [ ] **B4: Fix Rejection Dead-end** (allow resubmission after rejection)
- [ ] **B5: Implement Learner Notifications for Decisions**
- [ ] **Fix User-Visible Errors**:
    - [ ] Import `User` in `AssignmentController`
    - [ ] Create `quizzes/results.blade.php` view
    - [ ] Fix `users/template` route order
    - [ ] Render `session('error')` in app layout

## Phase 2: Progress Engine
- [ ] **Implement ProgressService**: Centralize calculation formula
- [ ] **Database Update**: Add `completed_quizzes`, `total_quizzes`, `computed_at` columns
- [ ] **Hooks**: Recalculate progress on lesson/quiz/module mutations
- [ ] **Backfill**: Create command to recalculate existing records

## Phase 3: Role & Permission Hardening
- [ ] **Role Middleware**: Apply to `my-progress`, `my-enrollments`, and quiz routes
- [ ] **Visibility Guards**: Hide learner-specific data from admins/instructors and vice versa
- [ ] **Enrollment Guard**: Prevent non-learners from being assigned to modules

## Phase 4: Feature Enhancements
- [ ] **Notification Service**: Centralize event-based triggers (Email + DB)
- [ ] **Certificate Management**: Add UI for manual issue/revoke
- [ ] **Activity Logging**: Implement admin-only audit trail

## Phase 5: UI/UX (Module Player & Builder)
- [ ] **Module Syllabus**: Left-rail navigation with state icons
- [ ] **Resume Point**: "Continue Learning" functionality
- [ ] **Course Builder**: Single-page module/lesson/quiz editor
