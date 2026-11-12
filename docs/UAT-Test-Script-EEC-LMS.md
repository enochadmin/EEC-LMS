# User Acceptance Test (UAT) Script & Sign-Off Pack
## EEC Learning Management System (EEC LMS)

| Document Control | |
| --- | --- |
| Document ID | EEC-LMS-UAT-001 |
| Title | Business Owner User Acceptance Test Script — EEC LMS |
| Version | 1.0 |
| Status | Ready for Execution |
| Date | 12 November 2026 |
| Prepared by | Business Development / QA |
| Companion SRS | [SRS-EEC-LMS.md](file:///c:/Users/Henok%20Petros/Desktop/Automation%20Projects/Laravel%20Projects/EEC-LMS/docs/SRS-EEC-LMS.md) (`EEC-LMS-SRS-001` v1.0) |
| Tracking Sheet | [UAT-Test-Tracker-EEC-LMS.csv](file:///c:/Users/Henok%20Petros/Desktop/Automation%20Projects/Laravel%20Projects/EEC-LMS/docs/UAT-Test-Tracker-EEC-LMS.csv) |

> [!NOTE]
> **Status Review Note:** No UAT script or tracker existed in `docs/` prior to this baseline. This document and its companion CSV tracker (`docs/UAT-Test-Tracker-EEC-LMS.csv`) establish the complete 63-case UAT suite mapped 1-to-1 against `docs/SRS-EEC-LMS.md` Sections 5, 6, 13, and 14.

---

## 1. UAT Objectives & Business Sign-Off Criteria

This UAT pack allows institutional stakeholders ("Business Owners") to validate that **EEC-LMS** operates safely, accurately, and transparently across real training lifecycles before full rollout.

### Exit & Go-Live Criteria
1. **100% Pass Rate on `P0` Core Operational Cases** (Authentication, Enrolment & Prerequisites, Sequential Delivery, Auto-Graded Quizzes, Completion Approval, Certificate Issuance & Verification, Escalation Cron, Audit Logging).
2. **Governance Triage Completed on Known Limitations (`LIM-01`..`LIM-20`):** Several security and edge-case tests (`UAT-QZ-06`, `UAT-APL-04`, `UAT-RPT-04`, `UAT-SEC-01`..`UAT-SEC-04`) intentionally probe gaps verified in SRS Section 13. Business Owners must record each finding as either **Must Fix Before Launch** or **Accepted Operational Risk (with SOP Mitigation)**.
3. **CSV Tracker Completed & Signed:** Every row in `UAT-Test-Tracker-EEC-LMS.csv` contains Tester Name, Date, Execution Status (`Pass` / `Fail` / `Blocked` / `Known Gap`), and Sign-Off Notes.

---

## 2. Environment Readiness & Test Accounts

### 2.1 Pre-Execution Technical Checklist
- [ ] Application deployed on staging/UAT URL with `php artisan storage:link` verified (`public/storage/branding/eec-logo.jpg` loads HTTP 200).
- [ ] Database migrated (`55` migrations / `37` tables) and seeded (`RolePermissionSeeder`: 4 roles, 10 permissions).
- [ ] Built frontend assets present (`public/build/manifest.json`) so EEC light-blue/teal palette (`#28aeb8`) and Alpine toggles (`Read more`, password visibility) operate cleanly.
- [ ] Cron/CLI runner accessible for scheduled jobs (`php artisan lms:send-training-reminders`, `php artisan lms:send-certificate-renewal-reminders`).
- [ ] Optional: SMTP mail driver configured for password resets and CSV import invitations; `MICROSOFT_*` / `GOOGLE_*` env vars + `laravel/socialite` configured if testing live OAuth SSO.

### 2.2 Test Persona Accounts

| Persona Code | Role(s) | Seeded / Setup Credentials | Purpose in UAT |
| --- | --- | --- | --- |
| `ADM-1` | `admin` | `admin@example.com` / `password` *(seeded)* | System config, branding, roles, users, departments, activity logs, reports, all approvals |
| `INS-1` | `instructor` | `instructor@example.com` / `password` *(seeded)* | Primary course author, learner assignment, grading, certificate issuance, reports |
| `INS-2` | `instructor` | *(Create via `/users/create`)* | Peer instructor without ownership of `INS-1`'s course (used to test scoping & `LIM-*` gaps) |
| `MGR-1` | `instructor_manager` | *(Create via `/users/create`, set as Dept Head)* | Course co-management, overdue dept escalation recipient, report access check (`LIM-02`) |
| `LRN-1` | `learner` | `learner@example.com` / `password` *(seeded)* | Primary learner (assigned `INS-1` as manager or inside `MGR-1`'s department) |
| `LRN-2` | `learner` | *(Create via `/users/create`)* | Second learner in same course to test Peer Review & cohort discussions |
| `EXT-1` | Public / Guest | Unauthenticated browser / `/verify/{number}` | Public verification, login screen, and self-registration check (`LIM-01`) |

---

## 3. Business Owner Suite Allocation

| Suite Code | Domain | Cases | Primary Business Owner Role |
| --- | --- | --- | --- |
| `UAT-AUTH` | Authentication, Login UI, SSO & Self-Registration | `01–06` (6) | IT / Security Administrator |
| `UAT-USER` | User Provisioning, CSV Import, Roles & Departments | `01–06` (6) | HR / LMS Administrator |
| `UAT-CRS` | Course Authoring, Template CSV, Media & Prerequisites | `01–07` (7) | Curriculum Lead / Senior Instructor |
| `UAT-LRN` | Course Player, Read More UX, Sequential Mode & Time Logs | `01–06` (6) | Course Instructor & Learner Rep |
| `UAT-QZ` | Quizzes, Timers, Cooldowns, Attempts & Written Answers | `01–07` (7) | Assessment Lead / Instructor |
| `UAT-ENR` | Discover Catalogue, Requests & Direct Assignments | `01–05` (5) | Training Coordinator / Instructor |
| `UAT-APL` | Lesson Sign-Off, Course Completion & Retake Queues | `01–05` (5) | Training Manager / Instructor |
| `UAT-CW` | Coursework Submissions, Peer Review & Moderation | `01–05` (5) | Senior Instructor / Academic QA |
| `UAT-CERT` | Branding, PDF Certificates, Revocation & Verification | `01–05` (5) | Compliance & Certification Officer |
| `UAT-REN` | 30-Day Renewal Reset, Snapshots & Reminder Escalations | `01–03` (3) | Compliance Officer / HR Manager |
| `UAT-RPT` | Executive Dashboards, Filtered Reports & CSV Exports | `01–04` (4) | Training Director / Data Owner |
| `UAT-SEC` | Object Scoping, Separation of Duties & Audit Logs | `01–04` (4) | Security & Internal Audit Officer |

---

## 4. Detailed UAT Test Cases

### Suite 1: Authentication & Single Sign-On (`UAT-AUTH`)

#### `UAT-AUTH-01` — Single-Column EEC Login UI & Password Visibility Toggle
- **Priority:** `P0` | **SRS Ref:** `FR-AUTH-01`, `NFR-USE-01` | **Owner:** IT / Security Admin
- **Preconditions:** Unauthenticated browser session at `/login`.
- **Steps:**
  1. Navigate to `/login`.
  2. Inspect page layout, logo, background colour, and footer.
  3. Type a test password into the password field and click the Show/Hide password eye button twice.
  4. Submit wrong credentials (`wrong@example.com` / `badpass`), then submit `ADM-1` credentials.
- **Expected Result:** Single-column login card displays EEC Logo and Learning Logo (no Laravel logo or LMS description panel), footer shows `© 2026 EEC Learning Management System` and `Encrypted Session`, eye icon toggles plain text vs masked characters cleanly, wrong credentials show generic error, and `ADM-1` redirects to `/dashboard`.

#### `UAT-AUTH-02` — Institutional SSO Redirect & Graceful Unconfigured Handling
- **Priority:** `P1` | **SRS Ref:** `FR-AUTH-02`, `LIM-20` | **Owner:** IT / Security Admin
- **Preconditions:** On `/login` with Microsoft & Google SSO buttons visible below the login form.
- **Steps:**
  1. *(When SSO keys are not configured)* Click Microsoft SSO or Google SSO button (`/auth/sso/microsoft/redirect`).
  2. *(When configured with valid OAuth tenant)* Authenticate using a provisioned EEC email vs an external unprovisioned email.
- **Expected Result:** Unconfigured provider redirects back to `/login` with clear `sso_error` message instead of a 500 error. Configured SSO logs in existing email (`LOWER(email)`) and blocks unprovisioned emails with an admin contact prompt.

#### `UAT-AUTH-03` — Public Self-Registration Exposure & Role Assignment Check
- **Priority:** `P0` | **SRS Ref:** `FR-AUTH-03`, `LIM-01` | **Owner:** IT / Security Admin
- **Preconditions:** Guest session (`EXT-1`).
- **Steps:**
  1. Open `/register`.
  2. Register a new user with Name, unused Email, and matching 8+ char Password.
  3. Inspect assigned role and `department_id` as `ADM-1` in `/users`.
- **Expected Result:** Account is created with `learner` role and `department_id = null` and logs straight in. **Governance Flag (`LIM-01`):** Business Owner must decide whether `/register` should be disabled or restricted prior to production launch.

#### `UAT-AUTH-04` — Password Reset & Profile Password Update
- **Priority:** `P0` | **SRS Ref:** `FR-AUTH-04` | **Owner:** IT / Security Admin
- **Preconditions:** `LRN-1` logged in; mail log/SMTP readable if testing forgot-password.
- **Steps:**
  1. Request reset link on `/forgot-password` for `LRN-1`.
  2. While logged in as `LRN-1`, open `/profile` and update password via `/password` providing incorrect current password (expect validation fail), then correct current password.
- **Expected Result:** Current password check blocks unauthorised change; valid change saves hashed password and works on next sign-in.

#### `UAT-AUTH-05` — Email Update Resets Verification Timestamp
- **Priority:** `P1` | **SRS Ref:** `FR-AUTH-05` | **Owner:** IT / Security Admin
- **Preconditions:** Logged in user with verified email.
- **Steps:**
  1. Open `/profile`, change email address, and save (`PATCH /profile`).
  2. Inspect user record / verification state.
- **Expected Result:** Updated email persists and `email_verified_at` is cleared (`null`).

#### `UAT-AUTH-06` — Logout Session Invalidation
- **Priority:** `P0` | **SRS Ref:** `FR-AUTH-06` | **Owner:** IT / Security Admin
- **Preconditions:** Authenticated user on `/dashboard`.
- **Steps:**
  1. Click Logout (`POST /logout`).
  2. Press Browser Back or visit `/dashboard` directly.
- **Expected Result:** User is redirected to `/`, and subsequent requests to `/dashboard` redirect to `/login`.

---

### Suite 2: User, Role & Organisation Governance (`UAT-USER`)

#### `UAT-USER-01` — Manual User Creation with Auto Employee ID & Org Hierarchy
- **Priority:** `P0` | **SRS Ref:** `FR-USER-01` | **Owner:** HR / LMS Admin
- **Preconditions:** Logged in as `ADM-1`; at least one Department exists.
- **Steps:**
  1. Open `/users/create`.
  2. Fill `first_name`, `last_name`, unique `email`, 8-char confirmed `password`, `role = learner`, `department_id`, `job_title`, and `manager_id = INS-1`. Submit.
  3. Inspect newly created user in `/users`.
- **Expected Result:** User saves with auto-generated sequential `employee_id` (`E0000x`), assigned `learner` role in both Spatie and `user_has_role`, and department/manager linkage.

#### `UAT-USER-02` — Bulk CSV User Import (Happy Path & Error Handling)
- **Priority:** `P1` | **SRS Ref:** `FR-USER-02`, `LIM-10` | **Owner:** HR / LMS Admin
- **Preconditions:** Logged in as `ADM-1`.
- **Steps:**
  1. Download template from `/users/template/csv`.
  2. Add 1 valid new learner row with new department name (`Safety`), 1 existing email row (updated name), 1 invalid email row, and 1 typo role (`learners`). Upload at `/users/import`.
  3. Inspect status message and resulting user list.
- **Expected Result:** New department `Safety` is auto-created; existing user updated; invalid email row skipped and surfaced in banner; typo-role row reveals `LIM-10` (created with `password = null` and no role silently).

#### `UAT-USER-03` — Role Management & Admin Protection Rules
- **Priority:** `P0` | **SRS Ref:** `FR-USER-03`, `BR-30` | **Owner:** IT / Security Admin
- **Preconditions:** Logged in as `ADM-1` on `/roles`.
- **Steps:**
  1. Create a new role `compliance_auditor` with `view certificates` only.
  2. Attempt to rename or delete the `admin` role.
  3. Attempt to delete a role still assigned to >= 1 user.
- **Expected Result:** Custom role saves; renaming/deleting `admin` is blocked with error banner; deleting an in-use role is blocked.

#### `UAT-USER-04` — Department Head Eligibility Enforcement
- **Priority:** `P1` | **SRS Ref:** `FR-USER-04`, `BR-28` | **Owner:** HR / LMS Admin
- **Preconditions:** Logged in as `ADM-1` on `/departments/create`.
- **Steps:**
  1. Inspect Department Head dropdown options.
  2. Select `MGR-1` (`instructor_manager` without `learner` role) and create department `Civil Engineering`.
  3. Attempt via crafted request or UI to assign `LRN-1` as `department_head_id`.
- **Expected Result:** Eligible list excludes learners; `MGR-1` saves as department head; `LRN-1` fails validation.

#### `UAT-USER-05` — User Self-Deletion Guard Check & Admin User Deletion
- **Priority:** `P2` | **SRS Ref:** `FR-USER-07`, `LIM-13` | **Owner:** IT / Security Admin
- **Preconditions:** Logged in as `ADM-1`.
- **Steps:**
  1. Create a disposable user and delete via `/users/{id}`.
  2. Check UI whether `ADM-1` has a Delete button on own row (`LIM-13`).
- **Expected Result:** Disposable user is removed; confirm whether UI/controller permits `ADM-1` self-delete (`LIM-13` triage).

#### `UAT-USER-06` — Consolidated Learning Portfolio & Profile History
- **Priority:** `P1` | **SRS Ref:** `FR-USER-05`, `FR-GOV-04` | **Owner:** Learner Rep
- **Preconditions:** `LRN-1` has >= 1 completed or active course and logged time.
- **Steps:**
  1. Open `/profile` as `LRN-1` and inspect summary cards, time per course, 8-week activity strip, and certificates.
  2. Navigate to `/profile/history`.
- **Expected Result:** Accurate completed courses, active enrolments, pending enrolment requests, and earned certificates display.

---

### Suite 3: Course Authoring, Template CSV & Prerequisites (`UAT-CRS`)

#### `UAT-CRS-01` — Manual Course Creation with Course Guide & Multi-Media
- **Priority:** `P0` | **SRS Ref:** `FR-CRS-01`, `FR-CRS-03` | **Owner:** Curriculum Lead
- **Preconditions:** Logged in as `INS-1` with at least 1 Category.
- **Steps:**
  1. Navigate to `/modules/create/manual`.
  2. Enter title, category, `course_type = sequential`, long Overview (> 5 lines), Training Topics, Learning Outcomes, 2 PDFs (< 10 MB), 1 MP4 (< 30 MB), and valid YouTube URL. Save as `draft`.
- **Expected Result:** Redirects to `/modules/{id}` showing attached PDFs, video player, Course Guide, and `draft` badge.

#### `UAT-CRS-02` — Publish Course & Learner Discover Visibility Transition
- **Priority:** `P0` | **SRS Ref:** `FR-CRS-01`, `BR-07` | **Owner:** Curriculum Lead
- **Preconditions:** Draft course from `UAT-CRS-01`.
- **Steps:**
  1. As `LRN-1`, open `/discover` and search for the draft course.
  2. As `INS-1`, click Publish (`POST /modules/{id}/publish`).
  3. Refresh `/discover` as `LRN-1`.
- **Expected Result:** Course is invisible in `/discover` while `draft` and appears immediately once `published`.

#### `UAT-CRS-03` — Three-Step CSV Course Template Builder (End-to-End)
- **Priority:** `P1` | **SRS Ref:** `FR-CRS-02` | **Owner:** Curriculum Lead
- **Preconditions:** Logged in as `INS-1`.
- **Steps:**
  1. Open `/modules/create/template`, define 2 lessons and 1 quiz, and save Step 1.
  2. Download the pre-filled CSV (`#MODULE`, `#LESSONS`, `#QUIZZES`, `#QUESTIONS`, `#NOTES`).
  3. Fill lesson descriptions, matching attachment filenames, and 2 MCQ questions (`correct_option = a` / `2`); upload CSV + media files at Step 3.
- **Expected Result:** Single atomic transaction creates module, 2 ordered lessons with attached media, 1 quiz, and 2 questions with options. Uploading a corrupted CSV rolls back cleanly with error feedback.

#### `UAT-CRS-04` — Prerequisite Gating & Transitive Cycle Prevention (BFS)
- **Priority:** `P0` | **SRS Ref:** `FR-CRS-05`, `BR-09` | **Owner:** Curriculum Lead
- **Preconditions:** Published courses `Course A` and `Course B` where `Course B` has `Course A` as prerequisite.
- **Steps:**
  1. Edit `Course A` as `INS-1`.
  2. Inspect the selectable Prerequisites list on `/modules/{A}/edit`.
- **Expected Result:** `Course A` (self) and `Course B` (would create `A -> B -> A` cycle) are excluded from valid prerequisite candidates.

#### `UAT-CRS-05` — Course Advisor Assignment & Co-Author Permissions
- **Priority:** `P1` | **SRS Ref:** `FR-CRS-04`, `FR-LSN-02`, `BR-35` | **Owner:** Curriculum Lead
- **Preconditions:** `INS-1` owns `Course A`; `MGR-1` added as Advisor on `Course A`.
- **Steps:**
  1. Log in as `MGR-1`.
  2. Create a new lesson in `Course A`, then verify edit capability on own lesson vs `INS-1`'s pre-existing lesson.
  3. Verify `MGR-1` can view `Course A` enrolment/completion approvals.
- **Expected Result:** Advisor `MGR-1` can author new lessons and review approvals for `Course A`, and `canBeEditedBy` grants advisor lesson edits while denying non-advisors.

#### `UAT-CRS-06` — Category Creation & Deletion Protection
- **Priority:** `P1` | **SRS Ref:** `FR-CRS-08`, `BR-30` | **Owner:** LMS Admin
- **Preconditions:** Logged in as `INS-1` or `ADM-1` (`manage modules`).
- **Steps:**
  1. Create category `Field Operations`, link 1 module to it, then attempt to delete the category.
  2. Create an empty category `Temporary` and delete it.
- **Expected Result:** Non-empty category deletion is rejected (`Cannot delete category with modules.`); empty category deletes cleanly.

#### `UAT-CRS-07` — Instructor Course Index Tabs & Draft Visibility (`LIM-19`)
- **Priority:** `P2` | **SRS Ref:** `FR-CRS-06`, `LIM-19` | **Owner:** Curriculum Lead
- **Preconditions:** `INS-1` owns a `draft` course; `INS-2` logged in at `/modules`.
- **Steps:**
  1. Open `/modules` as `INS-2` and check `Created by me` vs `Available courses` tabs.
- **Expected Result:** Tabs separate owned vs other modules (`LIM-19` verifies whether `INS-1`'s draft course appears in `Available courses` — review with Business Owner).

---

### Suite 4: Learning Delivery, Read More UX & Time Tracking (`UAT-LRN`)

#### `UAT-LRN-01` — Course Show `Read More` Progressive Disclosure UX
- **Priority:** `P1` | **SRS Ref:** `FR-LRN-01`, `NFR-USE-01` | **Owner:** Learner Rep
- **Preconditions:** Module with long Overview text (> 4 lines) and populated Course Guide fields (`Methodology`, `Learning Outcomes`, etc.).
- **Steps:**
  1. Open `/modules/{id}`.
  2. Observe Overview truncation (`line-clamp-3`) and collapsed Course Guide detail toggle.
  3. Click `Read more` on Overview and `Show course details` in Course Guide, then click `Show less` / `Hide details`.
- **Expected Result:** Page opens uncluttered with compact preview text; clicking toggles smoothly expands/collapses full details without page reload.

#### `UAT-LRN-02` — First-Opened Milestone vs Assigned Idle State
- **Priority:** `P1` | **SRS Ref:** `FR-LRN-02` | **Owner:** Learner Rep
- **Preconditions:** `LRN-1` newly assigned to `Course A` (has not opened `/modules/{A}` yet).
- **Steps:**
  1. Check `module_progress.first_opened_at` before opening course (expect `null`).
  2. Log in as `LRN-1` and open `/modules/{A}`.
  3. Check `module_progress.first_opened_at`.
- **Expected Result:** `first_opened_at` populates only after `LRN-1` actually visits the course page.

#### `UAT-LRN-03` — Sequential Lesson Locking & Unlock Transition
- **Priority:** `P0` | **SRS Ref:** `FR-LSN-04`, `BR-12` | **Owner:** Course Instructor
- **Preconditions:** Sequential course with Lesson 1 -> Lesson 1 Quiz -> Lesson 2; `LRN-1` enrolled.
- **Steps:**
  1. As `LRN-1`, open `/modules/{id}/lessons/{lesson2}` directly before completing Lesson 1.
  2. Open Lesson 1 and click Complete Lesson (`POST .../complete`). Attempt Lesson 2 again while Lesson 1 is `pending`.
  3. As `INS-1`, approve Lesson 1, then have `LRN-1` pass Lesson 1 Quiz and open Lesson 2.
- **Expected Result:** Lesson 2 blocks with error while Lesson 1 is unapproved or Lesson 1 Quiz unpassed, and unlocks immediately once Lesson 1 is `approved` AND Lesson 1 Quiz is `passed`.

#### `UAT-LRN-04` — Free-Mode Non-Sequential Lesson Access
- **Priority:** `P1` | **SRS Ref:** `FR-LSN-05` | **Owner:** Learner Rep
- **Preconditions:** Course with `course_type = 'free'`, Lesson 1 and Lesson 2; `LRN-1` enrolled.
- **Steps:**
  1. As `LRN-1`, open Lesson 2 directly before Lesson 1 and submit completion.
- **Expected Result:** Lesson 2 opens and accepts submission without prerequisite lesson errors.

#### `UAT-LRN-05` — Active Learning Time Heartbeat Persistence & Staff Exclusion
- **Priority:** `P0` | **SRS Ref:** `FR-LRN-03`, `BR-04`, `BR-29` | **Owner:** Data / Analytics Owner
- **Preconditions:** `LRN-1` enrolled in `Course A`; `INS-1` and `ADM-1` not enrolled.
- **Steps:**
  1. Stay on Lesson 1 of `Course A` for >= 1 heartbeat cycle as `LRN-1` (verify `POST /api/learning-time` returns `200` `{"tracked": true}`).
  2. Open the same lesson as `INS-1` and `ADM-1` (verify heartbeat returns `202` `{"tracked": false}`).
  3. Send invalid `seconds = 301` payload (expect `422` validation failure).
- **Expected Result:** Only enrolled learner time is written to `learning_time_logs`; staff previews create zero time rows; > 300s payloads are rejected.

#### `UAT-LRN-06` — Curriculum Modification Triggers Progress Recalculation
- **Priority:** `P1` | **SRS Ref:** `FR-PRG-03`, `BR-01` | **Owner:** Course Instructor
- **Preconditions:** `Course A` has 1 approved lesson for `LRN-1` (progress = `100%`, before final approval).
- **Steps:**
  1. As `INS-1`, add Lesson 2 to `Course A`.
  2. Check `LRN-1`'s progress on `/my-progress`.
- **Expected Result:** Progress drops automatically from `100%` to `50%` (`1 / 2` tasks).

---

### Suite 5: Quizzes, Timers, Attempts & Grading (`UAT-QZ`)

#### `UAT-QZ-01` — Enrolled-Only Quiz Access & Sequential Final Quiz Gate
- **Priority:** `P0` | **SRS Ref:** `FR-QZ-03`, `BR-06`, `BR-12` | **Owner:** Assessment Lead
- **Preconditions:** Sequential course with Lesson 1 (`approved`), Lesson 2 (not approved), and Final Quiz (`lesson_id = null`).
- **Steps:**
  1. As `ADM-1` or unenrolled `INS-2`, browse to `/quizzes/{final}/take`.
  2. As enrolled `LRN-1`, browse to `/quizzes/{final}/take` before Lesson 2 is approved.
  3. Approve Lesson 2, then open `/quizzes/{final}/take` as `LRN-1`.
- **Expected Result:** Non-learner/admin/unenrolled redirected (`Only enrolled learners can take quizzes.`); final quiz blocked until all course lessons approved & lesson quizzes passed.

#### `UAT-QZ-02` — Server-Side Quiz Timer Persistence Across Page Refresh
- **Priority:** `P0` | **SRS Ref:** `FR-QZ-04`, `BR-13` | **Owner:** Assessment Lead
- **Preconditions:** Quiz configured with `time_limit_minutes = 5`; `LRN-1` eligible to take.
- **Steps:**
  1. Open `/quizzes/{id}/take`, note countdown timer, wait 30 seconds, and hard-refresh the browser (`F5`).
- **Expected Result:** Remaining time continues from ~4m30s rather than resetting to 5m00s; `QuizAttempt` row reuses existing open attempt.

#### `UAT-QZ-03` — Passing Score Auto-Grade & Single-Pass Progress Credit
- **Priority:** `P0` | **SRS Ref:** `FR-QZ-06`, `BR-01`, `BR-03` | **Owner:** Assessment Lead
- **Preconditions:** MCQ quiz (`passing_score = 70`), `LRN-1` sitting active attempt.
- **Steps:**
  1. Select answers scoring >= 70% and submit.
  2. Check result view (`passed = true`), `module_progress.percentage`, and dashboard notification for `INS-1`.
- **Expected Result:** `QuizAttempt` closes with `status = 'passed'`, task-based course progress updates immediately, and staff notification fires.

#### `UAT-QZ-04` — Attempt Cap & Failed Attempt Cooldown Enforcement
- **Priority:** `P0` | **SRS Ref:** `FR-QZ-04`, `BR-14` | **Owner:** Assessment Lead
- **Preconditions:** Quiz configured with `attempts_allowed = 2`, `cooldown_minutes = 15`.
- **Steps:**
  1. Submit failing answers (< passing score) on Attempt 1. Immediately revisit `/quizzes/{id}/take`.
  2. After cooldown expires (or adjusting test quiz cooldown to `1` min and waiting), fail Attempt 2.
  3. Revisit `/quizzes/{id}/take`.
- **Expected Result:** Cooldown blocks immediate retry showing wait time; after Attempt 2 fails, maximum attempts message locks further sittings.

#### `UAT-QZ-05` — Question & Option Presentation Shuffling
- **Priority:** `P1` | **SRS Ref:** `FR-QZ-05` | **Owner:** Assessment Lead
- **Preconditions:** Quiz with 4+ MCQ questions, `shuffle_questions = true`, `shuffle_options = true`.
- **Steps:**
  1. Open `/quizzes/{id}/take` as `LRN-1` and `LRN-2` side by side (after finishing/retaking) and compare question/option order.
- **Expected Result:** Question order and option display order vary rather than rendering strictly in insertion order.

#### `UAT-QZ-06` — Written-Answer-Only Quiz Dead-End Probe (`LIM-04` & `LIM-09`)
- **Priority:** `P1` | **SRS Ref:** `FR-QZ-02`, `FR-QZ-07`, `LIM-04`, `LIM-09` | **Owner:** Assessment Lead
- **Preconditions:** Quiz containing **only** `short` (written-answer, zero-option) questions; `LRN-1` enrolled.
- **Steps:**
  1. As `LRN-1`, submit written answer to `/quizzes/{id}/submit`. Check `quiz_attempts` and course progress.
  2. As `INS-1`, grade answer via `POST /answers/{answer}/grade`. Re-check `QuizAttempt` and course progress.
- **Expected Result:** **Known Limitation Verification (`LIM-04`/`LIM-09`):** No `QuizAttempt` row is created on submission (`$percentageAuto === null`), and `gradeAnswer()` updates `user_answers.points_awarded` without recording a passing attempt or incrementing progress. Business Owner must ban written-only quizzes or prioritise remediation.

#### `UAT-QZ-07` — Mixed MCQ + Short Answer Evaluation Check
- **Priority:** `P2` | **SRS Ref:** `FR-QZ-06`, `FR-QZ-07` | **Owner:** Assessment Lead
- **Preconditions:** Quiz with 1 MCQ (10 pts) + 1 Short Answer (10 pts), `passing_score = 70`.
- **Steps:**
  1. Answer MCQ correctly and submit short answer text.
- **Expected Result:** Result screen scores `100%` based solely on `$totalAutoPoints` while displaying `pendingGradingPoints = 10` notice; document whether Business Owner accepts MCQ-only denominator or wants pending-manual hold.

---

### Suite 6: Course Catalogue, Enrolment & Assignment (`UAT-ENR`)

#### `UAT-ENR-01` — Discover Catalogue Filtering & Readiness Tabs
- **Priority:** `P0` | **SRS Ref:** `FR-ENR-01` | **Owner:** Training Coordinator
- **Preconditions:** Published courses exist: one already enrolled by `LRN-1`, one unlocked, one locked behind an incomplete prerequisite, and one with pending request.
- **Steps:**
  1. Log in as `LRN-1` and open `/discover`.
  2. Switch across `All`, `Ready`, `Requested`, and `Locked` tabs, plus Category/Department/Search filters.
- **Expected Result:** Enrolled course is hidden; each remaining published course appears in the accurate tab with pagination preserved across filters.

#### `UAT-ENR-02` — Self-Enrolment Request & Prerequisite Gate
- **Priority:** `P0` | **SRS Ref:** `FR-ENR-02`, `BR-08` | **Owner:** Training Coordinator
- **Preconditions:** `LRN-1` on `/discover` viewing Ready course `Course A` and Locked course `Course B`.
- **Steps:**
  1. Click Enroll on `Course A`. Attempt clicking Enroll a second time.
  2. Submit crafted `POST /modules/{B}/enroll` bypassing UI disabled button.
- **Expected Result:** `Course A` creates 1 `pending` `EnrollmentRequest` and notifies `INS-1`; duplicate click is rejected; crafted request on `Course B` returns prerequisite block error.

#### `UAT-ENR-03` — Approval-Time Prerequisite Re-Check
- **Priority:** `P0` | **SRS Ref:** `FR-ENR-04`, `BR-10` | **Owner:** Training Coordinator
- **Preconditions:** `LRN-1` has pending `EnrollmentRequest` on `Course X`; after request was sent, `INS-1` adds `Course A` (uncompleted by `LRN-1`) as a prerequisite of `Course X`.
- **Steps:**
  1. Open `/enrollment-approvals` as `INS-1` and inspect warning badge on `LRN-1`'s row.
  2. Click Approve.
- **Expected Result:** Warning flag displays missing prerequisite; clicking Approve automatically declines the request with prerequisite rationale instead of creating a broken enrolment.

#### `UAT-ENR-04` — Instructor Direct Learner Assignment & Override Option
- **Priority:** `P0` | **SRS Ref:** `FR-ENR-03`, `BR-05`, `BR-11` | **Owner:** Course Instructor
- **Preconditions:** `INS-1` owns `Course B` (requires `Course A`); `LRN-2` has not completed `Course A`.
- **Steps:**
  1. Open `/modules/{B}/assign` as `INS-1`, select `LRN-2` + future `due_date`, leave `Override prerequisites` unticked, submit.
  2. Re-submit with `Override prerequisites` ticked.
  3. Attempt `/modules/{B}/assign` as `ADM-1`.
- **Expected Result:** Step 1 blocks with prerequisite error; Step 2 enrols `LRN-2`, initialises `ModuleProgress (0%)`, notifies `LRN-2`, and confirms override in flash message; Step 3 returns `403` to `ADM-1`.

#### `UAT-ENR-05` — Enrolment Rejection Requires Rationale & Learner Views
- **Priority:** `P1` | **SRS Ref:** `FR-ENR-04`, `FR-ENR-05`, `BR-15` | **Owner:** Training Coordinator
- **Preconditions:** Pending `EnrollmentRequest` in `/enrollment-approvals`.
- **Steps:**
  1. Click Reject with empty reason (expect validation error), then reject with reason `"Complete onboarding first"`.
  2. Check `LRN-1` notifications, `/my-enrollments`, and `/my-progress`.
- **Expected Result:** Reason is enforced and saved on `decision_reason`; learner sees notification and rejection context; `/my-enrollments` & `/my-progress` remain accurate.

---

### Suite 7: Review Queues, Completion Approval & Retakes (`UAT-APL`)

#### `UAT-APL-01` — Unified Lesson Approval, Rejection & Progress Delta
- **Priority:** `P0` | **SRS Ref:** `FR-APL-01`, `FR-APL-02`, `BR-02`, `BR-15` | **Owner:** Course Instructor
- **Preconditions:** `LRN-1` submitted Lesson 1 (`pending`) on a 2-lesson course.
- **Steps:**
  1. Open `/lesson-approvals` as `INS-1` and reject Lesson 1 with reason `"Upload reflection notes first"`.
  2. As `LRN-1`, see rejection reason and resubmit Lesson 1.
  3. As `INS-1`, approve Lesson 1, then check progress (`50%`). Also test rejecting an already-approved lesson (`0%`).
- **Expected Result:** Rejection mandates reason and alerts learner; resubmission resets `pending`; approval raises progress; subsequent rejection rolls progress back cleanly.

#### `UAT-APL-02` — Automatic Completion Queue Trigger at 100%
- **Priority:** `P0` | **SRS Ref:** `FR-APL-03`, `BR-16` | **Owner:** Training Manager
- **Preconditions:** 2-task course (`Course A`) without coursework requirement; `LRN-1` completed Task 1 (`50%`), Task 2 is a pending lesson.
- **Steps:**
  1. As `INS-1`, approve Task 2 in `/lesson-approvals`.
  2. Navigate to `/module-approvals`.
- **Expected Result:** Progress reaches `100%`, and a `pending` `ModuleCompletionApproval` row is created automatically with staff notification dispatched.

#### `UAT-APL-03` — Manual Completion Request Blocked by Unpassed Required Coursework
- **Priority:** `P0` | **SRS Ref:** `FR-APL-04`, `BR-17` | **Owner:** Training Manager
- **Preconditions:** Course with `assignment_submission_required = true`, 1 lesson (`approved`), 1 published `CourseAssignment` (`submission = null` or `fail`).
- **Steps:**
  1. As `LRN-1`, click Request Completion (`POST /modules/{id}/request-completion`).
- **Expected Result:** Request is blocked with message listing unfinished required assignment(s); `ModuleCompletionApproval` is not created via this route (`LIM-05` tests the parallel auto-open bypass).

#### `UAT-APL-04` — Final Course Approval, Status Completion & Certificate Trigger
- **Priority:** `P0` | **SRS Ref:** `FR-APL-05` | **Owner:** Training Manager
- **Preconditions:** Pending `ModuleCompletionApproval` for `LRN-1` in `/module-approvals`.
- **Steps:**
  1. Enter optional future `valid_until` date (1 year out) and click Approve.
  2. Verify `AssignedModule.status`, `ModuleProgress.percentage`, `certificates` list, and learner notification.
- **Expected Result:** Assignment becomes `completed`, progress = `100%`, unique `EEC-YYYY-NNNN` PDF certificate is issued and downloadable, and learner receives completion notification.

#### `UAT-APL-05` — Retake Request Submission, Approval & Reset Behaviour (`LIM-07`)
- **Priority:** `P1` | **SRS Ref:** `FR-APL-06`, `LIM-07` | **Owner:** Assessment Lead
- **Preconditions:** `LRN-1` exhausted attempts (`2/2`) on Quiz 1 OR completed Lesson 1.
- **Steps:**
  1. As `LRN-1`, submit retake request for Lesson 1 and another for Quiz 1 via `/retake-requests`.
  2. As `INS-1`, approve both in `/retake-requests`.
  3. Have `LRN-1` attempt Quiz 1 again (`UAT` probe for `LIM-07`) and resubmit Lesson 1.
- **Expected Result:** Lesson retake deletes `LessonCompletion` and recalculates progress down cleanly; Quiz retake reveals `LIM-07` (deletes `UserAnswer` without resetting `QuizAttempt` count used by `attempts_allowed`).

---

### Suite 8: Applied Coursework, Peer Review & Discussions (`UAT-CW`)

#### `UAT-CW-01` — Publishing Coursework Assignment with Attachment Brief
- **Priority:** `P1` | **SRS Ref:** `FR-CW-01` | **Owner:** Senior Instructor
- **Preconditions:** Module has `assignment_submission_required = true` and `peer_feedback_required = true`; `LRN-1` & `LRN-2` enrolled.
- **Steps:**
  1. Open `/modules/{id}/work` as `INS-1`, create assignment `"Structural Case Study"`, attach a 2 MB PDF brief, set future `due_at`, tick `peer_review_enabled`, set `peer_reviews_required = 1`.
- **Expected Result:** Assignment created, brief stored privately on `local` disk, and enrolled learners notified (`assignmentPublished`).

#### `UAT-CW-02` — Enrolled Submission, Deadline Block & Private Download Control
- **Priority:** `P1` | **SRS Ref:** `FR-CW-02`, `FR-CW-07`, `NFR-SEC-02` | **Owner:** Academic QA
- **Preconditions:** Active assignment with `due_at` in future.
- **Steps:**
  1. Log in as `LRN-1`, download brief PDF, and upload a `.docx` submission (`POST /coursework/{assignment}/submit`).
  2. Confirm an unenrolled user cannot access `/coursework/{assignment}` or download submission/brief (`403`).
  3. Move `due_at` into the past (on a test assignment) and attempt submission.
- **Expected Result:** Valid file uploads privately, brief/submission downloads succeed only for authorised users, and past-due upload returns `422`.

#### `UAT-CW-03` — Random Peer Assignment & Automatic Promotion to Instructor Review
- **Priority:** `P1` | **SRS Ref:** `FR-CW-03`, `FR-CW-04`, `BR-19` | **Owner:** Academic QA
- **Preconditions:** `LRN-1` submitted while `LRN-2` is enrolled; `peer_reviews_required = 1`.
- **Steps:**
  1. Verify `PeerReview` created assigning `LRN-2` and submission `status = 'peer_review'`.
  2. Log in as `LRN-2`, download `LRN-1`'s file, and submit feedback (`POST /coursework/peer-reviews/{id}/review`).
- **Expected Result:** Once all required peer reviews are submitted, `LRN-1` submission promotes automatically to `status = 'instructor_review'` and `INS-1` is notified.

#### `UAT-CW-04` — Peer Moderation Gate Prior to Instructor Pass/Fail Grading
- **Priority:** `P1` | **SRS Ref:** `FR-CW-05`, `BR-18`, `LIM-11` | **Owner:** Senior Instructor
- **Preconditions:** Submission in `instructor_review` with unmoderated `PeerReview`.
- **Steps:**
  1. Open `/coursework/{assignment}/review` as `INS-1` and attempt to grade `pass` BEFORE moderating `PeerReview`.
  2. Moderate `PeerReview` as `approved` (with note), then grade submission as `pass`.
- **Expected Result:** Unmoderated grading returns `422` (`Complete and moderate all required peer feedback before grading this submission.`); post-moderation `pass` transitions submission to `passed` and notifies `LRN-1`.

#### `UAT-CW-05` — Assignment Discussions & Threaded Replies
- **Priority:** `P2` | **SRS Ref:** `FR-CW-06` | **Owner:** Academic QA
- **Preconditions:** `peer_feedback_required = true`, `LRN-1` & `LRN-2` enrolled.
- **Steps:**
  1. Post a top-level discussion topic on the assignment as `LRN-1`.
  2. Reply via nested comment as `LRN-2` (`parent_comment_id`).
- **Expected Result:** Discussion and nested comment thread render cleanly; unenrolled users are blocked (`403`).

---

### Suite 9: Certificates, Branding & Public Verification (`UAT-CERT`)

#### `UAT-CERT-01` — Institutional Branding & Signature Configuration
- **Priority:** `P1` | **SRS Ref:** `FR-CERT-07`, `FR-USER-06` | **Owner:** Compliance / Admin
- **Preconditions:** Logged in as `ADM-1` on `/admin/branding`.
- **Steps:**
  1. Update `org_name`, `org_tagline`, `primary_color` (`#28aeb8`), `cert_footer_text`, upload institutional logo & fallback signature.
  2. Upload a personal signature image for `INS-1`.
- **Expected Result:** Settings persist in `settings` table and files save under `public` storage; `INS-1.signature_path` takes precedence on certificates issued by `INS-1` (`BR-22`).

#### `UAT-CERT-02` — Sequential Numbering, Per-Cycle Uniqueness & PDF Regeneration
- **Priority:** `P0` | **SRS Ref:** `FR-CERT-01`, `FR-CERT-02`, `BR-20`, `BR-21` | **Owner:** Compliance Officer
- **Preconditions:** Newly issued certificate from `UAT-APL-04`.
- **Steps:**
  1. Inspect certificate number format (`EEC-YYYY-NNNN`), view inline (`/certificates/{id}/view`), and download PDF.
  2. Verify branding colours, EEC logo, and `INS-1`'s signature inside rendered PDF.
  3. Attempt issuing a duplicate manual certificate for same `(LRN-1, Course A, Cycle 1)`.
  4. Temporarily delete the generated PDF file on disk and click `Download` again.
- **Expected Result:** Format matches `EEC-YYYY-NNNN`; duplicate cycle issuance is blocked; missing PDF regenerates transparently on demand.

#### `UAT-CERT-03` — Public No-Login Verification (`/verify/{number}`)
- **Priority:** `P0` | **SRS Ref:** `FR-CERT-04`, `NFR-SEC-03` | **Owner:** Compliance Officer
- **Preconditions:** Logged-out browser session (`EXT-1`).
- **Steps:**
  1. Visit `/verify/{valid_lowercase_certificate_number}` (test case-insensitivity).
  2. Inspect HTTP response header `X-Robots-Tag`.
  3. Visit `/verify/EEC-2026-9999` (non-existent) and an expired certificate number.
- **Expected Result:** Valid certificate displays holder, course, issue/expiry dates, and `valid` badge without login; `X-Robots-Tag: noindex, nofollow` present; expired shows `expired`; unknown shows `not_found`.

#### `UAT-CERT-04` — Revocation Authority & Post-Revocation Verification (`LIM-15`)
- **Priority:** `P1` | **SRS Ref:** `FR-CERT-06`, `BR-23`, `LIM-15` | **Owner:** Compliance Officer
- **Preconditions:** Certificate issued by `INS-1`.
- **Steps:**
  1. Attempt `DELETE /certificates/{id}` as `INS-2` (another instructor). Expect `403`.
  2. Delete/revoke as `INS-1` (issuer) or `ADM-1`.
  3. Confirm learner notification, deletion of PDF file from storage, and `/verify/{number}` response (`not_found` per `LIM-15`).
- **Expected Result:** Non-issuer instructor blocked; issuer/admin succeeds; PDF cleaned up and learner notified (`LIM-15` documented for Business Owner decision on explicit revocation status).

#### `UAT-CERT-05` — Certificate Registry Scoping & Filter Parity (`LIM-14`)
- **Priority:** `P2` | **SRS Ref:** `FR-CERT-05`, `LIM-14` | **Owner:** Compliance Officer
- **Preconditions:** Certificates issued by `INS-1` and `INS-2`.
- **Steps:**
  1. Open `/certificates/manage` as `INS-1` vs `ADM-1`.
  2. Test `module_id`, `department_id`, `date_from`, `date_to` filters as both roles.
- **Expected Result:** `INS-1` only sees certificates they issued or for their created courses; `ADM-1` sees all learner certificates with full dropdown/date filtering (`INS-1` filter limitation per `LIM-14`).

---

### Suite 10: Credential Renewal Cycles & Automated Escalations (`UAT-REN`)

#### `UAT-REN-01` — 30-Day Renewal Auto-Enrolment, Snapshot & Cycle Reset
- **Priority:** `P0` | **SRS Ref:** `FR-REN-01`, `FR-REN-02`, `FR-REN-04`, `BR-24`, `BR-25` | **Owner:** Compliance Officer
- **Preconditions:** `LRN-1` holds `completed` assignment (Cycle 1) and active certificate whose `valid_until` is set to `today + 25 days`.
- **Steps:**
  1. Execute `php artisan lms:send-certificate-renewal-reminders`.
  2. Inspect `certificate_renewals`, `assigned_modules`, `lesson_completions`, `quiz_attempts`, `module_progress`, and run the command a **second time** immediately.
  3. Complete Cycle 2 and approve completion (`ModuleCompletionApprovalController::approve`).
- **Expected Result:** First run inserts 1 `certificate_renewals` row with JSON `progress_snapshot`, increments `cycle_number` to `2`, clears Cycle 1 progress/completions/attempts/approvals, and sets `status = 'assigned'`. Second run does NOT re-reset Cycle 2 (`lockForUpdate` + unique `certificate_id`). Cycle 2 earns a new certificate (`cycle_number = 2`).

#### `UAT-REN-02` — Superseded Certificate & Incomplete Assignment Edge Cases
- **Priority:** `P1` | **SRS Ref:** `FR-REN-01`, `FR-REN-03`, `BR-24` | **Owner:** Compliance Officer
- **Preconditions:** Cycle 1 expired/expiring certificate superseded by Cycle 2 certificate for same `(LRN-1, Course A)`.
- **Steps:**
  1. Run `php artisan lms:send-certificate-renewal-reminders`.
- **Expected Result:** Cycle 1 certificate is skipped cleanly because a newer certificate exists; no duplicate renewal row or reset occurs.

#### `UAT-REN-03` — Training Due-Date Reminders & Multi-Tier Overdue Escalations
- **Priority:** `P0` | **SRS Ref:** `FR-NTF-02`, `FR-NTF-03`, `FR-NTF-05`, `BR-26`, `BR-27` | **Owner:** HR Manager
- **Preconditions:** Test learner `LRN-1` (manager = `INS-1`, department head = `MGR-1`) has incomplete enrolments with `due_date` staged at `today + 7d`, `today - 1d`, `today - 3d`, `today - 7d`, and `today - 14d`.
- **Steps:**
  1. Execute `php artisan lms:send-training-reminders` twice back-to-back.
  2. Inspect notifications for `LRN-1`, course creator `INS-1`, dept head `MGR-1`, and `ADM-1`, plus `assigned_modules.status`.
- **Expected Result:** Past-due assignments flip to `'overdue'`; notifications dispatch strictly to `[7d pre-due]`, `[1d]`, `[3d staff]`, `[7d mgr/dept head]`, and `[14d admin]` tiers; second run produces `Sent 0` due to `workflow_notification_deliveries` deduplication.

---

### Suite 11: Analytics, Dashboards & Reporting (`UAT-RPT`)

#### `UAT-RPT-01` — Role-Specific Dashboard KPIs & Health Verdicts
- **Priority:** `P0` | **SRS Ref:** `FR-RPT-01`, `FR-RPT-04`, `BR-33`, `BR-34` | **Owner:** Training Director
- **Preconditions:** Data populated across enrolled learners, overdue tasks, and quiz attempts.
- **Steps:**
  1. Visit `/dashboard` as `ADM-1`, `INS-1`, and `LRN-1`.
  2. Verify target gauge (`80%`), course health verdicts (`idle` / `attention` / `steady` / `doing_well`), top performer (`70% progress + 30% max quiz`), and learner 14-day due-soon list.
- **Expected Result:** Each persona sees role-appropriate metrics matching database state without staff-preview inflation.

#### `UAT-RPT-02` — Filtered Reports & Inverted Date Handling
- **Priority:** `P0` | **SRS Ref:** `FR-RPT-02`, `BR-31`, `BR-32` | **Owner:** Training Director
- **Preconditions:** Logged in as `ADM-1` (all modules) and `INS-1` (own/advised/assigned modules).
- **Steps:**
  1. Open `/reports`, filter by Department and Course.
  2. Submit inverted dates (`from > to`), e.g. `from = today`, `to = 30 days ago`.
  3. Switch to > 62-day range vs <= 62-day range.
- **Expected Result:** Inverted dates auto-swap gracefully; > 62d plots monthly chart labels (`M Y`) while <= 62d plots daily labels; `INS-1` scope restricts to managed courses.

#### `UAT-RPT-03` — CSV Report Export Parity & Top-25 Learner Time Cap (`LIM-16`)
- **Priority:** `P0` | **SRS Ref:** `FR-RPT-03`, `LIM-16` | **Owner:** Data Owner
- **Preconditions:** Active filters set on `/reports`.
- **Steps:**
  1. Export `/reports/export?type=courses`, `type=learners`, and `type=quizzes` keeping active `from`/`to`/`module_id`/`department_id`.
  2. Open CSVs in Microsoft Excel.
- **Expected Result:** Files render UTF-8 characters cleanly (BOM present) and match on-screen numbers 1-to-1; confirm Business Owner awareness that `learners` export caps at top 25 time-logged rows (`LIM-16`).

#### `UAT-RPT-04` — `instructor_manager` Report Guard Verification (`LIM-02`)
- **Priority:** `P1` | **SRS Ref:** `LIM-02` | **Owner:** Training Director
- **Preconditions:** Logged in as `MGR-1` (`instructor_manager`).
- **Steps:**
  1. Attempt direct navigation to `/reports` and `/reports/export`.
- **Expected Result:** Returns `403 Forbidden` per current as-built code (`LIM-02`). Business Owner decides whether to unblock before launch.

---

### Suite 12: Security, Object Scoping & Audit Governance (`UAT-SEC`)

#### `UAT-SEC-01` — Cross-Course Tampering Probe on Lesson Approvals, Retakes & Questions (`LIM-03`, `LIM-06`, `LIM-09`)
- **Priority:** `P0` | **SRS Ref:** `LIM-03`, `LIM-06`, `LIM-09` | **Owner:** Security / Audit Officer
- **Preconditions:** `INS-1` owns `Course A` with a pending `LessonCompletion`, pending `RetakeRequest`, and Quiz; `INS-2` (`instructor`) is NOT author or advisor of `Course A`.
- **Steps:**
  1. Using `INS-2`'s authenticated session, inspect `/lesson-approvals` and `/retake-requests` UI (confirm `Course A` items are hidden).
  2. Craft direct HTTP `PATCH /lesson-completions/{id}/approve`, `PATCH /retake-requests/{id}/approve`, or `GET /quizzes/{quiz}/edit` targeting `Course A`.
- **Expected Result:** **Critical Gap Verification:** Current code permits those direct cross-course endpoints because controller handlers lack `authorizeReviewer` / `ModuleAccess::canManage`. Recorded as P0 remediation gate (Gate A) prior to multi-instructor production rollout.

#### `UAT-SEC-02` — Unscoped Legacy Completion Endpoint & Auto-Open Coursework Bypass (`LIM-05`, `LIM-08`)
- **Priority:** `P0` | **SRS Ref:** `LIM-05`, `LIM-08` | **Owner:** Security / Audit Officer
- **Preconditions:** Course with `assignment_submission_required = true` where `LRN-1` has NOT passed the assignment.
- **Steps:**
  1. Approve `LRN-1`'s final lesson so progress hits `100%` (`LIM-05` check on `/module-approvals`).
  2. Test `AssignmentController::complete()` endpoint (`LIM-08`).
- **Expected Result:** **Critical Gap Verification:** Approving last lesson opens `ModuleCompletionApproval` despite missing coursework (`LIM-05`), and `complete()` flips status without approval/certificate (`LIM-08`). Must be triaged before regulated compliance rollout.

#### `UAT-SEC-03` — Knowledge Repository Cross-Department Download Check (`LIM-12`)
- **Priority:** `P1` | **SRS Ref:** `FR-GOV-02`, `LIM-12` | **Owner:** Security / Audit Officer
- **Preconditions:** Knowledge file uploaded to Department X; self-registered user `EXT-1` (`department_id = null`) or learner in Department Y logged in.
- **Steps:**
  1. Visit `/knowledge` and click Download on Department X's file.
- **Expected Result:** Currently succeeds (`LIM-12`). Security Officer decides whether Knowledge Base is intentionally company-wide or requires department scoping.

#### `UAT-SEC-04` — Immutable Activity Log Verification & Secret Scrubbing
- **Priority:** `P0` | **SRS Ref:** `FR-GOV-01`, `NFR-SEC-01` | **Owner:** Security / Audit Officer
- **Preconditions:** `ADM-1` logged in; recent mutations performed (`PUT /modules/{id}`, `PATCH /module-approvals/{id}/approve`, password update).
- **Steps:**
  1. Open `/admin/activity` as `ADM-1` and filter by actor, action, and date range.
  2. Inspect stored `meta` payload on user create/password update.
  3. Attempt to visit `/admin/activity` as `INS-1` and `LRN-1`.
- **Expected Result:** All state-changing actions appear with actor, IP, route, and parameters; `password`/`token` fields are absent from JSON meta; non-admins receive `403`.

---

## 5. Executive UAT Sign-Off Sheet

| Stakeholder Role | Representative Name | Suites Reviewed | Known Gaps Decision (`Gate A–D`) | Signature & Date |
| --- | --- | --- | --- | --- |
| **Business Sponsor / Training Director** | | `UAT-RPT`, `UAT-ENR`, `UAT-APL` | | |
| **IT & Security Administrator** | | `UAT-AUTH`, `UAT-USER`, `UAT-SEC` | | |
| **Curriculum & Academic Lead** | | `UAT-CRS`, `UAT-LRN`, `UAT-QZ`, `UAT-CW` | | |
| **Compliance & Certification Officer** | | `UAT-CERT`, `UAT-REN` | | |
| **Learner Representative** | | `UAT-LRN`, `UAT-ENR`, `UAT-USER-06` | | |
