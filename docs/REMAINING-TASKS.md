# EEC-LMS Remaining Tasks (Pre-Launch Checklist)

> **Last Updated:** 2026-12-07

This is the consolidated list of tasks still open after resolving `LIM-01` (self-registration blocked), `LIM-03`–`LIM-11` (Gate A, Gate B, Excel user import with password/dropdowns, peer-review deadlock), and `LIM-15` (soft certificate revocation).

---

## 1. Governance & Access (High / Medium Priority)
1. **`LIM-02` — `instructor_manager` Access to `/reports` (P1):**
   - `ReportController::__construct()` currently restricts `/reports` and `/reports/export` to `admin` and `instructor`.
   - **Action:** Decide with Business Owner whether to allow `instructor_manager` scoped to `managedModuleIds()`, or formally document that reports are restricted to `admin` and `instructor`.
2. **`LIM-12` — Knowledge Base Department/Enrolment Scoping:**
   - `KnowledgeFileController::index()` and `download()` currently allow any authenticated user to browse/download all Knowledge Files.
   - **Action:** Scope Knowledge Files by user `department_id` or linked module enrolment (while keeping full access for `admin`/`instructor`).
3. **`LIM-16` — Reports Top-25 Learner Time Cap:**
   - `ReportController::index()` and the `learners` CSV export limit `learnerTimeRows` to `.limit(25)`.
   - **Action:** Keep top-25 for the dashboard summary if desired, but remove `.limit(25)` on the CSV export so larger cohorts export completely.

## 2. Quality & Edge-Case Polish (Low Priority)
4. **`LIM-13` — Admin Self-Deletion & Last-Admin Guard:**
   - Prevent an admin from deleting their own account (`$user->id === auth()->id()`) or the last remaining `admin` user in `UserController::destroy()`.
5. **`LIM-14` — Non-Admin Certificate Registry Filters:**
   - Apply `module_id`, `department_id`, `date_from`, and `date_to` filters for instructors in `CertificateController::adminIndex()` (currently applied only when `$isAdmin`).
6. **`LIM-17` — Custom Roles in Reminders & Learner Checks:**
   - Replace hardcoded `hasRole('learner')` / `role('learner')` checks in `WorkflowReminderService`, `QuizController`, `ModuleCompletionApprovalController`, and `LearningTimeController` with a permission check (e.g. `view certificates` / `take quizzes`) so custom learner roles receive reminders.
7. **`LIM-18` — Course Deletion Protection:**
   - Block hard deletion in `TrainingModuleController::destroy()` when active `AssignedModule` or issued `Certificate` records exist (or require archiving instead).
8. **`LIM-19` — Hide Other Instructors' Drafts in `/modules`:**
   - Filter `availableModules` in `TrainingModuleController::index()` to `status = 'published'` for non-admin instructors.

## 3. Operations, Environment & UAT Sign-Off (Required Before Go-Live)
9. **Database Migration on Staging/Production:**
   - Run `php artisan migrate` to apply the new certificate revocation columns (`revoked_at`, `revoked_by`, `revocation_reason`).
10. **Environment Configuration (`LIM-20`):**
    - Configure production `.env` for SMTP mail, Microsoft/Google SSO credentials (and `laravel/socialite` if SSO is enabled), `php artisan storage:link` for certificate logos/PDFs, and cron `php artisan schedule:run` for `lms:send-certificate-renewal-reminders` and `lms:send-training-reminders`.
11. **Execute UAT Sign-Off (`docs/UAT-Test-Tracker-EEC-LMS.csv`):**
    - Run and sign off the 63 UAT scenarios across all roles (`admin`, `instructor`, `instructor_manager`, `learner`) on staging.
12. **Git Housekeeping:**
    - Commit the latest updates (including `public/downloads/eec-3d-logo.gif`, Login page refresh, Excel user import, peer review fix, certificate soft revocation, and updated docs) and confirm whether the static `Admin Dashboard/` reference folder should stay or be removed/gitignored.
