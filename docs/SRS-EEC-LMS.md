# Software Requirements Specification (SRS)
## EEC Learning Management System (EEC LMS)

| Document Control | |
| --- | --- |
| Document ID | EEC-LMS-SRS-001 |
| Title | Software Requirements Specification — EEC Learning Management System |
| Version | 1.0 |
| Status | Baselined (as-built) |
| Date | 12 November 2026 |
| Prepared by | Business Analysis / Engineering |
| Baseline source | Application source code, database migrations, routes, and configuration in `EEC-LMS` (Laravel 12) |
| Intended audience | Business owners, product owners, instructors, LMS administrators, QA, developers, auditors |
| Review cycle | On every major release, or when a business rule in Section 6 changes |

### Revision History

| Version | Date | Author | Change |
| --- | --- | --- | --- |
| 0.1 | 12 Nov 2026 | Engineering | Code inventory and workflow extraction (Sections 1–4) |
| 1.0 | 12 Nov 2026 | Business Development / Engineering | Completed Sections 5–14: Functional Requirements, 35 Business Rules, Workflows, Schema Inventory, NFRs, KPIs, Route/Ops Inventory, Business Readiness Gates, 20 Verified Limitations (`LIM-01`..`LIM-20`), and Traceability Matrix |

---

## 1. Introduction

### 1.1 Purpose

This document specifies the functional and non-functional requirements of the EEC Learning Management System (EEC LMS) **as implemented**. It is a reference for:

- **Business owners** who need to know exactly what the platform does, who can do it, and which rules the system enforces.
- **QA and UAT testers** who need a stable requirement baseline to test against.
- **Developers** who need a single description of intended behaviour before changing code.
- **Auditors** who need evidence of access control, approval trails, and certificate integrity.

Every functional requirement in this document is traceable to source code (controller, service, route, or migration). Requirements that describe *desired* but **not implemented** behaviour are explicitly excluded and recorded in Section 13 (Known Limitations and Gaps).

### 1.2 Scope

EEC LMS is a server-rendered web application for delivering, tracking, and certifying internal training.

**In scope:**

1. Account access: login, self-registration, password reset, e-mail verification, optional institutional Single Sign-On.
2. User, role, permission, department, and manager administration; bulk user import.
3. Course authoring: manual builder and CSV template builder; categories; departments; advisors; prerequisites.
4. Learning content: lessons, multi-file media attachments, YouTube links, lesson-level and course-level quizzes.
5. Enrollment: self-service catalogue requests, instructor assignment, and approval workflows.
6. Learning delivery: sequential or free-order playback, lesson sign-off, quiz attempts, time-on-course tracking.
7. Progress calculation and completion approval.
8. Coursework: file submissions, peer review, instructor grading, discussions.
9. Certificates: automated issue, PDF generation, public verification, revocation, renewal cycles.
10. Notifications: in-app and e-mail workflow notifications; scheduled reminders and escalations.
11. Reporting: KPI dashboards, course/learner/quiz analytics, CSV export.
12. Governance: audit log, certificate branding, knowledge library.

**Out of scope (not implemented):**

- Third-party e-commerce, payment, or subscription billing.
- Native mobile applications.
- Public REST/GraphQL API for external systems.
- SCORM/xAPI content packaging.
- Live virtual classroom, video conferencing, or chat.
- Automatic translation/localisation beyond framework defaults.
- Offline learning.

### 1.3 Definitions, Acronyms, Abbreviations

| Term | Definition |
| --- | --- |
| **Module / Course** | A `training_modules` record: the unit a learner is enrolled in and certified for. Used interchangeably. |
| **Lesson** | An ordered content item inside a module (`lessons`). |
| **Task** | One unit of progress. Every lesson and every quiz is exactly one task. |
| **Quiz** | An assessment inside a module, optionally attached to one lesson (`quizzes`). |
| **Attempt** | One sitting of a quiz (`quiz_attempts`). |
| **Enrollment / Assignment** | A learner-to-module link (`assigned_modules`), with optional due date. |
| **Progress row** | The cached per-learner, per-module counters (`module_progress`). |
| **Approval queue** | One of four review queues: enrollment, lesson, course completion, retake. |
| **Cycle** | One certification period for a learner/module pair (`cycle_number`), used for renewals. |
| **Advisor** | An instructor attached to a course as a helper (`module_advisors`). |
| **RBAC** | Role-Based Access Control (Spatie Laravel Permission). |
| **UAT** | User Acceptance Testing. |
| **CSV** | Comma-Separated Values. |

### 1.4 References

| Ref | Document / Artefact |
| --- | --- |
| R1 | `README.md` — project overview and stack |
| R2 | `PROJECT-TRACKER.md` — delivery tracker |
| R3 | `docs/CODE-REVIEW.md`, `docs/LMS-RECOMMENDATIONS.md` — prior technical review |
| R4 | `routes/web.php`, `routes/auth.php`, `routes/console.php` — route contracts |
| R5 | `database/migrations/*` — physical data model |
| R6 | `app/Services/*` — business rule implementations |
| R7 | `database/seeders/RolePermissionSeeder.php` — role/permission baseline |
| R8 | `docs/UAT-Test-Script-EEC-LMS.md` — companion acceptance test script |
| R9 | IEEE 830 / ISO/IEC/IEEE 29148 — SRS structure conventions |

---

## 2. Overall Description

### 2.1 Product Perspective

EEC LMS is a self-contained Laravel 12 monolith. It replaces spreadsheet-based training administration with a single system of record for:

- who must be trained,
- what they must complete,
- who signs off that they completed it,
- what evidence (certificate) exists afterwards.

The system is **workflow-centric**: content alone does not complete a course. Completion requires learner action, assessment, and human approval, in that order.

### 2.2 Product Functions (Summary)

| # | Function group | Business outcome |
| --- | --- | --- |
| F1 | Identity and access | Only authorised people reach each area; every action is attributable |
| F2 | Organisation setup | Users, departments, managers, and roles mirror the institution |
| F3 | Course authoring | Instructors build courses manually or from a CSV template |
| F4 | Content delivery | Learners consume lessons, media, and quizzes under enforced order |
| F5 | Enrollment control | Learners request; instructors assign or approve |
| F6 | Assessment | Quizzes enforce pass marks, attempt caps, cooldowns, time limits |
| F7 | Progress and completion | One deterministic progress formula; instructor sign-off |
| F8 | Coursework | Assignments, peer feedback, instructor grading, discussions |
| F9 | Certification | Numbered PDF certificates, public verification, renewals |
| F10 | Communication | In-app and e-mail notifications, reminders, escalations |
| F11 | Reporting | Operational KPIs, per-course and per-learner analytics, CSV export |
| F12 | Governance | Audit trail, branding control, knowledge library |

### 2.3 User Classes and Characteristics

| Actor | Description | Technical skill | Frequency of use |
| --- | --- | --- | --- |
| **Learner** (`learner`) | Employee enrolled in training. Consumes lessons, sits quizzes, submits coursework, requests completion | Low | Daily / weekly during training |
| **Instructor** (`instructor`) | Authors and owns courses; assigns learners; reviews lesson and completion submissions; issues certificates for own courses | Medium | Daily |
| **Instructor Manager** (`instructor_manager`) | Instructor plus: appoints advisors to courses; broader course oversight | Medium | Daily |
| **Administrator** (`admin`) | Institute-wide configuration: users, departments, roles, categories, branding, audit log, all reports, all certificates | High | Daily |
| **Certificate verifier** (public, unauthenticated) | Any third party holding a certificate number | None | Ad hoc |
| **Scheduler / system** | Runs reminders and escalations nightly | N/A | Automated |

**Deliberate separation of duties (as implemented):**

- Administrators **cannot** assign courses to learners (`AssignmentController` aborts with 403). Assignment is an instructor responsibility.
- Administrators **do not** hold the `assign modules` or `approve enrollments` permissions in the seeded baseline, but are explicitly allowed to review enrollment requests in code.
- Instructors only manage courses they **created**; advisors may author lessons but not change course settings.
- Learners only ever see their own progress, certificates, and enrollments in transactional pages.

### 2.4 Operating Environment

| Layer | Requirement |
| --- | --- |
| Runtime | PHP 8.2+ (Laravel 12) |
| Web server | Apache / Nginx / `php artisan serve` |
| Database | MySQL 8 (configured in `.env`: `DB_CONNECTION=mysql`, database `eec_lms`). Migrations contain MySQL-specific DDL, so MySQL/MariaDB is the supported target. |
| Session / cache / queue | Database drivers (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`) |
| Front end | Blade templates, Tailwind CSS, Alpine.js, Vite 7 build |
| File storage | Laravel `public` disk (course media, branding, certificate PDFs) and `local` disk (submissions, briefs, knowledge files) |
| PDF engine | `barryvdh/laravel-dompdf` |
| RBAC | `spatie/laravel-permission` |
| Mail | SMTP or `log` driver (development default is `MAIL_MAILER=log`) |
| Scheduler | System cron running `php artisan schedule:run` every minute |
| Browser | Current Chrome, Edge, Firefox, Safari |

### 2.5 Design and Implementation Constraints

| ID | Constraint |
| --- | --- |
| C-01 | Server-rendered Blade views only; no SPA or public API. |
| C-02 | Five roles are seeded (`admin`, `instructor`, `instructor_manager`, `learner`) plus any custom roles created in the UI. Route guards use both role and permission middleware. |
| C-03 | Progress is derived from tasks, never stored as an editable percentage except the forced 100 % on approval. |
| C-04 | Certificate numbers are human-readable and sequential per calendar year (`EEC-YYYY-NNNN`). |
| C-05 | Uploaded videos must be browser-playable (`mp4`, `webm`); other formats are rejected at validation. |
| C-06 | Course media is limited to 20 documents × 10 MB and 10 videos × 30 MB per form submission. |
| C-07 | Submissions and briefs are capped at 20 MB and restricted to office/PDF formats. |
| C-08 | All state-changing requests are written to `activity_logs` with secrets stripped. |
| C-09 | Public certificate verification exposes only holder name, course, issue/expiry date, status, and issuer — no e-mail, department, or progress. |
| C-10 | Institutional SSO (Microsoft/Google) activates only when `laravel/socialite` is installed **and** provider credentials are configured; otherwise the login page must fall back to e-mail/password. |

### 2.6 Assumptions and Dependencies

| ID | Assumption / dependency |
| --- | --- |
| A-01 | Each learner is a named employee with a unique e-mail; the e-mail is the login identity. |
| A-02 | Departments and managers exist in the organisation and are maintained in the LMS. |
| A-03 | Instructors are the authoritative reviewers for their own courses. |
| A-04 | The scheduler is running; otherwise reminders and renewal automation do not fire (no in-request fallback). |
| A-05 | A mail transport is configured; otherwise notifications persist in-app but e-mail delivery is skipped/logged. |
| A-06 | Course media and certificate PDFs live on a persistent `public` disk that survives deployments. |
| A-07 | One learner/module pair has at most one enrollment, one progress row, and one completion approval record. |
| A-08 | Time-on-course is indicative (browser heartbeat), not forensic evidence. |

---

## 3. System Architecture

### 3.1 Architectural Style

Classic Laravel MVC with a **service layer for business rules**. Controllers validate input, authorise, and delegate; services own calculations and side effects.

```
Browser (Blade + Alpine + Tailwind)
        │  HTTP (session cookie, CSRF)
        ▼
routes/web.php ──► Middleware: auth, role:*, permission:*, LogActivity
        │
        ▼
Controller (validation, authorisation, orchestration)
        │
        ├──► Service layer
        │      ProgressService        task-based progress (single source of truth)
        │      PrerequisiteService    enrollment gating, cycle detection
        │      CertificateService     numbering, PDF, issue
        │      QuizAttemptService     attempt lifecycle, caps, cooldowns
        │      NotificationService    fan-out, de-duplication
        │      WorkflowReminderService reminders, escalations, renewals
        │      MediaService           multi-file attachments
        │      DashboardAnalyticsService / InstructorInsightsService / LearningHistoryService
        │
        ├──► Eloquent models ──► MySQL
        └──► Storage (public / local), Mail, DomPDF
```

### 3.2 Component Inventory

| Layer | Components | Responsibility |
| --- | --- | --- |
| Presentation | 120+ Blade views under `resources/views` | Role-specific dashboards, course player, approval queues, forms, certificates |
| Routing | `routes/web.php`, `routes/auth.php`, `routes/console.php` | ~90 named routes; auth routes are registered from `auth.php` |
| Controllers | 30+ controllers under `app/Http/Controllers` | Request handling and authorisation |
| Services | 10 services under `app/Services` | Business rules listed above |
| Models | 28 Eloquent models | Persistence, relationships, scopes (`enrolledOnly`, `completed`) |
| Middleware | `LogActivity`; Spatie `role` and `permission` aliases | Audit trail and access control |
| Notifications | `WorkflowNotification` + 2 dedicated classes | Database + optional mail channels |
| Console | 3 commands | Progress rebuild, training reminders, certificate renewals |
| Config | `config/*`, `.env` | Database, mail, filesystem, permissions |

### 3.3 Request Lifecycle (Representative)

1. Request hits `public/index.php`, is routed by `routes/web.php`.
2. Global web middleware runs, ending with `LogActivity` (which writes **after** the response for non-GET requests).
3. `auth` ensures a session; `role:`/`permission:` guards authorise.
4. Controller validates (FormRequest or inline `validate()`), then authorises object-level access (`ModuleAccess`, ownership checks, enrollment checks).
5. Controller calls a service for any calculation or multi-table write.
6. Service writes within a transaction where atomicity matters (template import, renewals, notification de-duplication).
7. Controller redirects with a flash `status` or `error`, or returns JSON for AJAX endpoints (`learning-time`, `my-progress`, approval buttons).

### 3.4 Source Layout (Key Paths)

| Path | Contents |
| --- | --- |
| `app/Http/Controllers/TrainingModuleController.php` | Course CRUD, publish, gating content to learners |
| `app/Http/Controllers/ModuleTemplateController.php` | Three-step CSV course builder |
| `app/Http/Controllers/LessonController.php` | Lesson CRUD, sequential unlock, completion submission |
| `app/Http/Controllers/QuizController.php` | Quiz CRUD, attempt start, scoring |
| `app/Http/Controllers/AssignmentController.php` | Enrollment assignment, evaluation views |
| `app/Http/Controllers/AssignmentWorkController.php` | Coursework submissions, peer review, grading |
| `app/Http/Controllers/*ApprovalController.php` | Four approval queues |
| `app/Http/Controllers/CertificateController.php` | Certificate list, issue, view, download, revoke |
| `app/Http/Controllers/ReportController.php` | Reports and CSV export |
| `app/Services/ProgressService.php` | The only progress formula |
| `app/Services/PrerequisiteService.php` | The only prerequisite gate |
| `database/migrations` | 55 migrations defining the physical schema (37 tables) |
| `resources/views/approvals/index.blade.php` | Shared review screen for all four queues |

### 3.5 Key Architectural Decisions

| ID | Decision | Rationale |
| --- | --- | --- |
| AD-01 | Progress computed from tasks, cached in `module_progress` | Eliminates the previous lesson/quiz double-counting and caps at 100 % |
| AD-02 | `module_progress.enrolledOnly()` scope mandatory for all aggregates | Prevents staff preview rows inflating completion rates |
| AD-03 | Approvals share one view with a normalised item shape | Four queues behave identically for reviewers |
| AD-04 | Media moved to `media_items` (many per owner) | Courses needed multiple handouts and videos, not one each |
| AD-05 | Certificate uniqueness is per (user, module, cycle) | Enables renewals without losing history |
| AD-06 | Notification de-duplication via `workflow_notification_deliveries.event_key` | Nightly jobs are idempotent |
| AD-07 | Sequential gating reads approved lesson completions, not "opened" | Prevents skipping ahead |
| AD-08 | Template import is transactional with session draft | No partial courses are written |

---

## 4. Actors, Roles, and Access Control

### 4.1 Permission Catalogue (Seeded)

| Permission | Admin | Instructor | Instructor Manager | Learner |
| --- | :---: | :---: | :---: | :---: |
| `manage modules` | ✓ | ✓ | ✓ | |
| `manage lessons` | ✓ | ✓ | ✓ | |
| `manage quizzes` | ✓ | ✓ | ✓ | |
| `manage knowledge` | ✓ | ✓ | ✓ | |
| `manage users` | ✓ | | | |
| `assign modules` | | ✓ | ✓ | |
| `approve enrollments` | | ✓ | ✓ | |
| `issue certificates` | ✓ | ✓ | ✓ | |
| `assign advisors` | ✓ | | ✓ | |
| `view certificates` | | | | ✓ |

> Administrators receive **every** permission except `assign modules`, `approve enrollments`, and `view certificates`; enrollment review is separately allowed to admins in `EnrollmentApprovalController`.

### 4.2 Access Matrix by Functional Area

| Area / Route | Learner | Instructor | Instructor Manager | Admin |
| --- | :---: | :---: | :---: | :---: |
| `/dashboard` | Own | Teaching | Teaching | Institute |
| `/discover` catalogue | ✓ | ✗ (redirect) | ✗ | ✗ |
| `/modules` list | Own enrolled | Own + others (split) | Own + others | All |
| Course create/edit/publish/delete | ✗ | Own only | Own only | All |
| Lesson authoring | ✗ | Own course / advised | Own course / advised | All |
| Quiz authoring | ✗ | Managed courses | Managed courses | All |
| `/modules/{m}/assign` | ✗ | Own course | Own course | ✗ (blocked) |
| `/enrollment-approvals` | ✗ | Own/advised courses | Own/advised | All |
| `/lesson-approvals` | ✗ | Managed courses | Managed courses | All |
| `/module-approvals` | ✗ | Managed courses | Managed courses | All |
| `/retake-requests` | Submit own | Review managed | Review managed | Review all |
| `/certificates` | Own | Own | Own | Own |
| `/admin/certificates` | ✗ | Issued by them / own courses | Same | All learner certificates |
| `/users`, `/departments`, `/roles` | ✗ | ✗ | ✗ | ✓ |
| `/categories` | ✗ | ✓ | ✓ | ✓ |
| `/knowledge` read | ✓ | ✓ | ✓ | ✓ |
| `/knowledge` write | ✗ | ✓ | ✓ | ✓ |
| `/reports`, `/reports/export` | ✗ | Own scope | ✗ (see LIM-02) | All |
| `/admin/activity`, `/admin/branding` | ✗ | ✗ | ✗ | ✓ |

### 4.3 Object-Level Authorisation Rules

| Rule | Implementation |
| --- | --- |
| Course management | Admin anywhere; otherwise `created_by = user` **and** role instructor/instructor_manager (`ModuleAccess::canManage`) |
| Learner assignment | Requires `assign modules` **and** `canManage`; admins rejected |
| Lesson editing | Admin; lesson author; course author only for legacy lessons with no author; course advisor. Managing the course alone is insufficient. |
| Lesson approval scope | Admin sees all; others only managed courses (created, advised, or assigned into) |
| Completion approval scope | Same managed-course scope; reviewer must be in scope or admin |
| Enrollment review scope | Admin all; otherwise creator or advisor of the course |
| Certificate revoke | Admin, or the instructor who issued it |
| Coursework files | Manager, owning learner, or an assigned peer reviewer |
| Report scope | Admin all; instructor limited to courses created, advised, or assigned by them |

---

## 5. Functional Requirements

Each functional requirement is grouped by business capability and carries a stable identifier, priority (`P0` Launch Critical, `P1` Core Operations, `P2` Enhancement), primary actor(s), and verifiable acceptance criteria.

### 5.1 Authentication & Single Sign-On (`FR-AUTH`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-AUTH-01` | P0 | **Email & Password Sign-In:** Authenticated sessions are created via `/login` with rate limiting and CSRF protection. The login screen displays a single-column EEC-branded form with a client-side Show/Hide password toggle and copyright/session security footer (`© 2026 EEC Learning Management System`, `Encrypted Session`). | Learners and staff authenticate cleanly without layout clutter; invalid credentials return standard validation feedback without revealing account existence. |
| `FR-AUTH-02` | P1 | **Institutional Single Sign-On (OAuth):** `/auth/sso/{provider}/redirect` and `/auth/sso/{provider}/callback` support `microsoft` and `google` providers via Laravel Socialite. Callback matches the returned email case-insensitively (`LOWER(email)`) to an existing provisioned user and logs in with session regeneration. | Unconfigured providers gracefully redirect back to `/login` with an informative error banner; unprovisioned external emails are denied login and directed to contact an administrator (no auto-provisioning). |
| `FR-AUTH-03` | P1 | **Self-Service Registration:** `/register` is active for guests (`RegisteredUserController::store`), validating `name`, unique lowercase `email`, and confirmed `password` (`Rules\Password::defaults()`), automatically assigning the `learner` role and logging the user in. | *Governance note:* Currently bypasses administrator approval and department assignment (see `LIM-01`). |
| `FR-AUTH-04` | P0 | **Password Recovery & Confirmation:** Password reset links (`/forgot-password`, `/reset-password/{token}`), authenticated password updates (`/password`), and sensitive action confirmation (`/confirm-password`) enforce minimum password complexity and invalidation rules. | Users can recover locked accounts without admin password resets when SMTP is configured. |
| `FR-AUTH-05` | P1 | **Email Verification Support:** Verification routes (`/verify-email`, `/email/verification-notification`) remain mounted for verified-workflow compatibility and reset `email_verified_at` when a user updates their email in profile settings. | Changing an email triggers re-verification state cleanly. |
| `FR-AUTH-06` | P0 | **Session Termination:** `POST /logout` invalidates the session, regenerates the CSRF token, and redirects to the public landing page. | Session cannot be replayed after logout. |

### 5.2 User, Role & Organisation Governance (`FR-USER`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-USER-01` | P0 | **Administrator User Provisioning:** Users with `manage users` create and edit users with `first_name`, `last_name`, unique `email`, role (`roles`), `department_id`, `job_title`, `phone`, `office_location`, `employment_type`, `hire_date`, and `manager_id`. Manual creation auto-generates sequential `employee_id` values (`E00001`, `E00002`, …) and minimum 8-character confirmed passwords. | HR/IT Admin provisions staff and learners with full organisational hierarchy (`department` and `manager`) used later for overdue escalations. |
| `FR-USER-02` | P1 | **Bulk CSV/XLS User Import & Template:** `/users/template/{extension?}` supplies downloadable `csv`/`xls` templates (`employee_id`, `first_name`, `last_name`, `email`, `role`, `department`). `POST /users/import` upserts users by email, auto-creates missing departments, syncs roles and `user_has_role`, and dispatches password-reset invitations best-effort. | Training Coordinators can onboard batches of learners without manual entry; invalid emails are skipped and reported in a summary banner (see `LIM-10`). |
| `FR-USER-03` | P0 | **Dynamic Role & Permission Management:** Admins (`role:admin`) manage custom roles and granular permission sets (`10` seeded permissions) via `/roles`. Protected rule: the `admin` role cannot be renamed or deleted, and any role with assigned users cannot be deleted. | Prevents accidental privilege lockout during organisational role adjustments. |
| `FR-USER-04` | P1 | **Department Directory & Heads:** Users with `manage users` manage departments (`name`, `location`, `department_head_id`). Eligible department heads are restricted by validation rule to `instructor` or `instructor_manager` users who do **not** also hold the `learner` role. | Department-level reporting and automated training escalation notifications route accurately to non-learner department heads. |
| `FR-USER-05` | P1 | **Profile & Learning Portfolio:** Authenticated users manage personal profile details and view their consolidated learning history, time-on-course breakdown, 8-week activity strip, and earned certificates via `/profile` and `/profile/history`. | Staff and learners maintain an auditable personal Continuing Professional Development (CPD) record. |
| `FR-USER-06` | P1 | **Signature Asset Governance:** Admins (`role:admin`) upload or remove per-user signature images on behalf of instructors/issuers via Branding settings, which appear on generated PDF certificates. | Ensures institutional authority on issued credentials. |
| `FR-USER-07` | P2 | **User Deletion & Self-Service Account Removal:** Admins may delete user accounts via `/users/{user}`, and authenticated users may delete their own account from `/profile` after confirming their current password. | *Governance note:* Admin user deletion lacks self-deletion guard (`LIM-13`). |

### 5.3 Course Authoring, Template CSV & Prerequisites (`FR-CRS`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-CRS-01` | P0 | **Manual Course Creation & Publishing Lifecycle:** Users with `manage modules` author courses with title, category, optional owning department, overview, course guide fields (`training_topics`, `learning_outcomes`, `methodology`, `target_audience`, `modality`, `start_date_description`, `difficulty_level`, `certificate_description`, `provider_name`), duration, status (`draft`, `published`, `archived`), delivery mode (`sequential` or `free`), and coursework flags (`assignment_submission_required`, `peer_feedback_required`). | Draft courses stay hidden from learner Discover catalogue until explicitly published (`/modules/{module}/publish` or status update). |
| `FR-CRS-02` | P1 | **Three-Step Template Course Builder (CSV):** Instructors create complete courses from a structured 3-step session-backed wizard: (1) define metadata + lesson/quiz skeleton, (2) download pre-filled UTF-8 BOM CSV with `#MODULE`, `#LESSONS`, `#QUIZZES`, `#QUESTIONS`, `#NOTES` sections, (3) upload filled CSV (`max:5120` KB) plus up to 40 batch media files (`max:102400` KB each) executed inside a single database transaction. | Eliminates slow manual form-by-form entry for large curricula; failed transactions roll back completely with no partial orphan data. |
| `FR-CRS-03` | P0 | **Multi-Attachment Course Media:** Courses support up to 20 PDFs (`max:10240` KB each), 10 browser-playable MP4/WebM videos (`max:30720` KB each), an optional YouTube link, selective deletion, and display-title renaming via `media_items`. | Long course descriptions and course guides on `/modules/{module}` include progressive disclosure (`Read more` / `Show less`) to avoid visual crowding. |
| `FR-CRS-04` | P1 | **Course Advisors Delegation:** Course owners and admins attach one or more `instructor` / `instructor_manager` users as course advisors (`module_advisors`), granting them lesson authoring, enrolment approval, and completion review authority on that course. | Supports co-teaching and backup reviewers when primary instructors are unavailable. |
| `FR-CRS-05` | P0 | **Prerequisite Gating & Transitive Cycle Prevention:** Modules declare required prerequisite courses (`module_prerequisites`). `PrerequisiteService` uses Breadth-First Search (BFS) across the directed dependency graph to identify and exclude any candidate module that would create a direct or transitive cycle (`A -> B -> C -> A`). | Impossible to configure circular prerequisites that permanently lock learners out of courses. |
| `FR-CRS-06` | P1 | **Course Scoping & Separation in Index:** Learners see only their assigned modules on `/modules`; non-admin instructors see split tabs (`Created by me` vs `Available courses`); admins see all modules. | Prevents learners from stumbling into unapproved draft content. |
| `FR-CRS-07` | P1 | **Course Editing & Deletion Authorisation:** Course edits, publishing, and deletion require `ModuleAccess::canManage` (admin or course `created_by`). Deletion cascades to `MediaService::deleteAll`. | *Governance note:* Hard deletion lacks soft-delete guard when learners/certificates exist (`LIM-19`). |
| `FR-CRS-08` | P1 | **Category Taxonomy Management:** Users with `manage modules` create, rename, and delete course categories; deletion is blocked if one or more modules belong to the category. | Protects catalogue Integrity and filter dropdowns. |

### 5.4 Lessons & Learning Materials (`FR-LSN`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-LSN-01` | P0 | **Lesson Authoring & Multi-Format Content:** Authorised authors create lessons ordered within a module (`order`, `estimated_minutes`), supporting rich text `content`, up to 20 PDFs (`max:10240` KB), up to 10 MP4/WebM videos (`max:30720` KB), and single/multiple deduplicated YouTube URLs. | Lesson additions/deletions immediately recalculate `ModuleProgress` totals for all enrolled learners (`ProgressService::recalculateForModule`). |
| `FR-LSN-02` | P0 | **Object-Level Lesson Edit Protection:** Editing/updating a lesson requires `Lesson::canBeEditedBy`: admin, the lesson's `created_by`, the course creator **only** for legacy lessons with null `created_by`, or a course advisor. | Prevents co-instructors from accidentally overwriting another author's lesson. |
| `FR-LSN-03` | P1 | **Syllabus Index Grouping:** `/lessons` groups visible lessons by course with aggregate estimated minutes, quiz counts, and editable badge counts scoped to courses managed by the user. | Instructors get a structured curriculum overview rather than a flat unsorted list. |
| `FR-LSN-04` | P0 | **Sequential Delivery Enforcement:** When a course has `course_type = 'sequential'`, learners accessing `/modules/{module}/lessons/{lesson}` are blocked with a redirect message unless every preceding lesson (by `order`) is **both** `approved` in `lesson_completions` **and** has all its lesson-linked quizzes passed. | Guarantees structured competency progression in regulated or technical training. |
| `FR-LSN-05` | P0 | **Free Delivery Mode:** When `course_type = 'free'`, enrolled learners may open and submit lessons in any sequence. | Supports flexible refresher and self-paced reference courses. |
| `FR-LSN-06` | P0 | **Learner Lesson Submission & Resubmission:** Enrolled learners submit lesson completion via `POST /modules/{module}/lessons/{lesson}/complete`, creating or resetting a `pending` `LessonCompletion` row (if new or previously `rejected`) and notifying managed staff. Already-approved lessons are idempotent. | Instructors receive immediate inbox notification; progress only increments once approved (`BR-02`). |

### 5.5 Quizzes, Question Bank & Attempts (`FR-QZ`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-QZ-01` | P0 | **Quiz Configuration & Placement:** Users with `manage quizzes` create quizzes tied to a module and optionally a specific lesson (`lesson_id` must belong to the selected module), configuring `passing_score` (1–100%), `time_limit_minutes` (1–600), `attempts_allowed` (`0` = unlimited, max 100), `cooldown_minutes` (0–10,080 / 7 days), `shuffle_questions`, and `shuffle_options`. | Enables both inline lesson checks and cumulative end-of-course final assessments. |
| `FR-QZ-02` | P0 | **Question Bank Authoring:** Authors add multiple-choice (`mcq` with selectable correct option index) or written-answer (`short`, zero options) questions with non-negative integer `points` and delete questions. | Supports both objective auto-graded exams and qualitative open-ended prompts (subject to `LIM-04` and `LIM-09`). |
| `FR-QZ-03` | P0 | **Quiz Sitting Access Control & Sequential Unlock:** Only enrolled `learner` users (non-admin) may start/submit quizzes. In `sequential` courses: (a) lesson-linked quizzes require prior lessons/quizzes approved & passed; (b) module-level final quizzes (`lesson_id = null`) require **every** course lesson approved **and** every lesson quiz passed. | Prevents un-enrolled previewers or out-of-sequence learners from writing attempts. |
| `FR-QZ-04` | P0 | **Server-Side Timer, Attempt Caps & Cooldown:** `QuizAttemptService` opens an active `QuizAttempt` (`in_progress`) with `expires_at` computed at start, resumes the open attempt across page refreshes without resetting the timer, blocks new starts when submitted attempts reach `attempts_allowed`, and enforces `cooldown_minutes` after a `failed` attempt. | Eliminates browser refresh timer-cheating exploits and enforces mastery cooldown periods. |
| `FR-QZ-05` | P0 | **Quiz Presentation Randomisation:** When enabled, questions and/or options are shuffled per sitting in `QuizAttemptService::presentation()`. | Reduces answer sharing across concurrent learners. |
| `FR-QZ-06` | P0 | **Auto-Grading & Progress Trigger:** On submission, MCQ items are auto-scored against `is_correct` options (`earnedPoints / totalAutoPoints * 100`); if auto-graded points > 0, `QuizAttempt` is closed (`passed` if `score >= passing_score`, else `failed`), `ProgressService::recalculate` runs, and staff are notified. | Immediate pass/fail feedback and live dashboard percentage update for MCQ quizzes (`LIM-04` documents written-only gap). |
| `FR-QZ-07` | P2 | **Manual Written Answer Grading Endpoint:** Staff with `manage quizzes` (or admin/instructor role) can record `points_awarded` and `is_graded = true` on individual `UserAnswer` rows via `QuestionController::gradeAnswer`. | Partial capability; does not yet recompute `QuizAttempt` totals (`LIM-09`). |

### 5.6 Course Catalogue, Assignment & Enrolment Approvals (`FR-ENR`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-ENR-01` | P0 | **Learner Self-Service Catalogue (`/discover`):** Learners browse published courses they are not yet enrolled in, filterable by search term, category, department, and readiness tab (`all`, `ready`, `requested`, `locked`), paginated 8 per page with honest tab counts. | Learners immediately distinguish courses ready to request from prerequisite-locked courses showing what must be completed first. |
| `FR-ENR-02` | P0 | **Self-Enrolment Request & Prerequisite Gate:** Learners submit an enrolment request via `POST /modules/{module}/enroll` only for `published` courses where they are not already enrolled, have no pending request, and satisfy all prerequisites (`PrerequisiteService::missingFor` is empty). | Prevents duplicate enrolment rows and out-of-order registrations; staff notified automatically. |
| `FR-ENR-03` | P0 | **Instructor Bulk/Direct Learner Assignment:** Users with `assign modules` and course ownership (`ModuleAccess::canManage`, admins explicitly rejected with `403`) assign one or more learners with optional `due_date`. Missing prerequisites block assignment unless `override_prerequisites` is explicitly ticked. | Instructors retain controlled flexibility for experienced hires while keeping admins separated from learner operations. |
| `FR-ENR-04` | P0 | **Enrolment Request Review & Re-Validation:** Reviewers (`admin` or `approve enrollments` on owned/advised courses) approve or reject requests on `/enrollment-approvals`. On approval, `PrerequisiteService::missingFor` is re-checked at decision time; if missing, the request is automatically rejected with rationale. Valid approvals idempotently create `AssignedModule`, initialize `ModuleProgress`, and notify the learner. | Closes race conditions where prerequisites changed between request and approval; rejections require a learner-facing `reason`. |
| `FR-ENR-05` | P1 | **Learner My Enrolments & My Progress Views:** Learners track active/completed enrolments, progress percentages, and JSON progress feeds via `/my-enrollments`, `/my-progress`, and `/api/my-progress`. | Transparent self-service tracking for learners. |
| `FR-ENR-06` | P2 | **Legacy Direct Assignment Completion:** `AssignmentController::complete` updates an `AssignedModule` row to `completed` directly. | *Governance note:* Unscoped shortcut that bypasses approval/certificate issuance (`LIM-08`). |

### 5.7 Learning Delivery & Time Tracking (`FR-LRN`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-LRN-01` | P0 | **Course Player & Consolidated Overview:** `/modules/{module}` serves both course overview/documents/videos (with `Read more` progressive disclosure for packed descriptions and Course Guide sections) and inline lesson completion/quiz launch status for enrolled learners. | Single hub for learners to consume intro materials and jump into next steps. |
| `FR-LRN-02` | P1 | **First-Opened Milestone Tracking:** Opening an enrolled course writes `module_progress.first_opened_at` once without marking idle newly assigned courses as "in progress / resumed". | Prevents newly assigned learners from appearing "in progress" before opening content. |
| `FR-LRN-03` | P0 | **Active Learning Time Heartbeat:** `POST /api/learning-time` records active seconds (`1–300` per heartbeat) per `(user_id, training_module_id, lesson_id, tracked_on)` date bucket and updates `module_progress.last_accessed_at`. | **Strict integrity rule:** Only enrolled `learner` non-admin users are persisted (`202` no-op for instructors/admins previewing content), keeping engagement reports unpolluted. |
| `FR-LRN-04` | P1 | **Activity Recency Visibility:** `last_accessed_at` and `learning_time_logs` drive recency indicators in instructor, admin, and personal profile views. | Identifies stalled learners before deadlines pass. |

### 5.8 Task-Based Progress & Recalculation (`FR-PRG`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-PRG-01` | P0 | **Single-Source Task-Based Formula:** `ProgressService` computes progress strictly as `(approved_lessons + passed_distinct_quizzes) / (total_lessons + total_quizzes) * 100`, capped at `100.00`% and `0.00`% when `total_tasks = 0`. Never uses an arbitrary weight split. | Fair and predictable progress regardless of whether a course has 10 lessons + 1 quiz or 1 lesson + 5 quizzes. |
| `FR-PRG-02` | P0 | **Enrolment Guard on Persistence:** `ProgressService::recalculate()` persists `ModuleProgress` **only** when a matching `AssignedModule` record exists (`assigned` vs preview). | Prevents staff previews from creating phantom progress rows in analytics (`ReportController` and `DashboardAnalyticsService`). |
| `FR-PRG-03` | P1 | **Automatic Module Recalculation on Curriculum Change:** Creating/deleting lessons or quizzes triggers `ProgressService::recalculateForModule` across all currently enrolled learners. | Adding a mandatory lesson appropriately adjusts learners' percentages before completion sign-off. |
| `FR-PRG-04` | P1 | **CLI Batch Rebuild & Orphan Pruning:** `php artisan lms:recalculate-progress [--module=ID] [--prune]` rebuilds `module_progress` across all (or one) modules and optionally deletes orphaned rows lacking an enrolment. | Operational recovery tool after bulk imports or manual database maintenance. |

### 5.9 Review & Approval Queues (`FR-APL`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-APL-01` | P0 | **Unified Queue UI Pattern:** Enrolment approvals, Lesson approvals, Completion approvals, and Retake requests share a searchable, status-tabbed (`pending`, `approved`, `rejected`) review interface showing summary counts (`pending`, `approved`, `rejected`, `this_week`). | Consistent operational workflow for busy reviewers. |
| `FR-APL-02` | P0 | **Lesson Completion Sign-Off:** Reviewers approve or reject submitted `LessonCompletion` rows. Rejection mandates a `reason` (`max:1000`); approval clears any prior rejection reason, recalculates progress, and notifies the learner. | *Governance note:* `approve`/`reject` lack per-course object scoping (`LIM-03`). |
| `FR-APL-03` | P0 | **Auto-Opening of Course Completion Review:** Whenever lesson approval brings `ProgressService` percentage to `100%`, `LessonCompletionController::openModuleReviewIfComplete` automatically opens a `pending` `ModuleCompletionApproval` (unless already `pending` or `approved`) and notifies managed staff. | Removes friction at course finish (`LIM-05` notes missing coursework gate on auto-open path). |
| `FR-APL-04` | P0 | **Learner-Initiated Course Completion Request:** Enrolled non-admin learners request completion via `/modules/{module}/request-completion`, gated on: `total_tasks > 0` (unless assignment-only), `completed_tasks == total_tasks`, and if `assignment_submission_required = true`, every published `CourseAssignment` having a `pass` submission. | Enforces full task + coursework mastery prior to final credentialing. |
| `FR-APL-05` | P0 | **Final Course Sign-Off & Certificate Trigger:** Scoped reviewers (`admin` or `managedModuleIds`) approve `ModuleCompletionApproval` (with optional `valid_until > today`), atomically setting `AssignedModule.status = 'completed'`, forcing progress to `100%` if below, issuing the certificate via `CertificateService`, and notifying the learner. Rejections mandate `reason`. | Single-click completion governance + automated credential generation. |
| `FR-APL-06` | P1 | **Retake Request Workflow (Lesson / Quiz / Course):** Learners submit polymorphic `RetakeRequest` rows (`quiz`, `lesson`, `module`); approvers (`manage users` or `assign modules`) approve or reject (with required `reason`). Approving resets targeted `UserAnswer`, `LessonCompletion`, or sets `AssignedModule.status = 'in_progress'` and recalculates progress. | Allows controlled remediation paths (`LIM-06` and `LIM-07` document scoping and reset completeness gaps). |

### 5.10 Applied Coursework, Peer Review & Discussions (`FR-CW`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-CW-01` | P1 | **Coursework Assignment Publishing:** Course managers (`ModuleAccess::canAssignLearners`) publish assignments when `assignment_submission_required` or `peer_feedback_required` is enabled, attaching optional briefs (`pdf,doc,docx,xls,xlsx,ppt,pptx`, max 20 MB on `local` disk), future `due_at`, `peer_review_enabled`, and `peer_reviews_required` (`1–5`). | Structured project/practical evaluations beyond MCQ tests. |
| `FR-CW-02` | P1 | **Enrolled Learner File Submission:** Prior to `due_at` (`422` if past deadline), enrolled learners upload one deliverable (`pdf,doc,docx,xls,xlsx,ppt,pptx`, max 20 MB on `local` private disk) plus optional note. Resubmission deletes prior file/peer reviews and resets result/feedback. | Protects intellectual property/learner submissions on private storage rather than public URLs. |
| `FR-CW-03` | P1 | **Random Peer Reviewer Assignment:** When `peer_review_enabled` and `peer_feedback_required` are both active, submission selects up to `peer_reviews_required` random enrolled peers (`inRandomOrder`), creating `PeerReview` rows (`status = 'peer_review'`) and notifying reviewers. If no peer exists, submission skips straight to `instructor_review`. | Scales feedback in large cohorts without requiring manual peer matching. |
| `FR-CW-04` | P1 | **Peer Feedback Submission & Auto-Escalation:** Assigned peer reviewers submit written feedback (`5–5000` chars). Once **all** assigned `PeerReview` rows on a submission reach `submitted`, `NotificationService::peerFeedbackSubmitted` promotes the submission from `peer_review` to `instructor_review` and notifies course staff. | Automates handoff from peer stage to instructor review. |
| `FR-CW-05` | P1 | **Peer Moderation Gate & Instructor Grading:** Course managers moderate each `PeerReview` (`approved` or `rejected` with optional `instructor_note`). Instructor grading (`pass`/`fail`) is blocked (`422`) until every assigned peer review has been moderated as `approved` or `rejected`. | Prevents unreviewed or abusive peer feedback from slipping past governance (`LIM-11` notes potential deadlock if a peer never submits). |
| `FR-CW-06` | P2 | **Assignment & Submission Discussions:** When `peer_feedback_required` is enabled, enrolled peers/instructors post top-level discussions and threaded `parent_comment_id` replies scoped to the course assignment or specific submission. | Encourages collaborative cohort learning. |
| `FR-CW-07` | P1 | **Protected File Downloads:** Briefs are downloadable only by course managers and enrolled learners; learner submissions only by course managers, the submitting learner, or an assigned peer reviewer. | Zero public exposure of coursework documents. |

### 5.11 Certificates, Branding & Public Verification (`FR-CERT`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-CERT-01` | P0 | **Sequential Cycle-Aware Certificate Numbering:** `CertificateService::issue` generates unique numbers formatted `EEC-YYYY-NNNN` resetting annually with collision avoidance and per-cycle uniqueness `(user_id, training_module_id, cycle_number)`. | Eliminates duplicate certificates per renewal cycle and gives compliance auditors sortable sequential serials. |
| `FR-CERT-02` | P0 | **Dynamic Branded PDF Rendering & Regeneration:** DomPDF renders `certificates.pdf` in A4 landscape onto `public/certificates/cert-*.pdf` embedding institutional branding (`Setting`: org name, logo, tagline, primary/secondary colours, footer, signature fallback). Missing PDF files on disk are regenerated on demand at `view`/`download`. | Certificates reflect live EEC branding even if storage cache was cleared. |
| `FR-CERT-03` | P1 | **Instructor Signature Precedence:** If the issuing user (`issued_by`) has an uploaded `signature_path` existing on `public` disk, it overrides the institutional fallback `Setting::SIGNATURE_PATH`. | Personalises official sign-off with the certifying instructor's signature. |
| `FR-CERT-04` | P0 | **Public No-Login Credential Verification:** `GET /verify/{number}` (case-insensitive trimmed lookup) displays credential validity (`valid`, `expired` if `valid_until->isPast()`, or `not_found`) with `X-Robots-Tag: noindex, nofollow`. | External employers/regulators can verify printed EEC certificates without LMS accounts (`LIM-15` notes revoked certificates show as `not_found`). |
| `FR-CERT-05` | P1 | **Manual Issuance & Filtered Registry:** Users with `issue certificates` can manually issue a certificate (`/certificates/issue/{user}/{module}`) with optional future `valid_until` and manage certificates on `/certificates/manage` (admin sees all learners + filters; instructors see issued/created courses). | Supports recognition of prior/external completion or re-issuance after revocation. |
| `FR-CERT-06` | P1 | **Scoped Certificate Revocation:** Only `admin` or the original `issued_by` user can delete/revoke a certificate; revocation removes the stored PDF, notifies the learner (`certificateRevoked`), and deletes the DB row. | Prevents unauthorised tampering with credentials issued by another instructor. |
| `FR-CERT-07` | P1 | **Institutional Branding Administration:** Admins (`role:admin`) update `org_name`, `org_tagline`, `primary_color`, `secondary_color`, `cert_footer_text`, and upload/remove `logo_path` & `signature_path` via `/admin/branding`. | Immediate zero-code visual branding control for the institution. |

### 5.12 Credential Renewal Cycles (`FR-REN`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-REN-01` | P0 | **Automated 30-Day Renewal Auto-Enrolment:** Within 30 days prior to `valid_until`, `WorkflowReminderService::sendCertificateRenewalReminders` runs transactionally (`lockForUpdate`) to insert a `certificate_renewals` record once per `certificate_id` (superseding prior certificates if a newer cycle credential already exists). | Learners never miss mandatory annual/periodic recertification due to manual oversight. |
| `FR-REN-02` | P0 | **Cycle Increment, Snapshot & Progress Reset:** When the learner's prior `AssignedModule` status is `completed`, renewal stores a `progress_snapshot` JSON (previous `cycle_number`, `certificate_number`, `issued_at`, `valid_until`, `completed_at`, `progress_percentage`, `completed_tasks`, `total_tasks`), increments `cycle_number`, deletes current cycle `LessonCompletion`, `QuizAttempt`, `UserAnswer`, `ModuleProgress`, `ModuleCompletionApproval`, and `RetakeRequest` rows, and sets `status = 'assigned'` with `due_date = max(valid_until, today)`. | Preserves full historical audit evidence of prior cycle performance while giving the learner a clean slate for Cycle N+1. |
| `FR-REN-03` | P1 | **Non-Completed Enrolment Handling & New Assignment Creation:** If no `AssignedModule` row exists, renewal creates a new `cycle_number >= 2` assignment (`status = 'assigned'`). If an incomplete assignment already exists, renewal records `action = 'already_enrolled'` and tightens `due_date` if missing or later than expiry. | Safely handles withdrawn/re-enrolled or edge-case learners without resetting ongoing cycle work. |
| `FR-REN-04` | P1 | **Cycle-Specific Certificate Uniqueness:** Incrementing `cycle_number` allows a learner to earn fresh certificates in Cycle 2, 3, … while retaining unique constraint `(user_id, training_module_id, cycle_number)` in `certificates`. | Multi-year compliance history stays intact for each learner. |

### 5.13 Notifications & Escalation Reminders (`FR-NTF`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-NTF-01` | P0 | **In-App Database Notifications & Deep-Linking:** `NotificationService` writes `database` notifications (`UserNotification`) accessible via `/notifications` and unread navbar polling (`/notifications/unread`). Clicking `/notifications/{id}/open` marks as read and resolves the target URL via `NotificationUrl`. | Staff and learners jump directly to pending approval queues, assignments, or certificates. |
| `FR-NTF-02` | P0 | **Idempotent Reminder & Escalation Ledger:** `workflow_notification_deliveries` enforces `unique(['user_id', 'event_key'])` so daily scheduler reruns never double-notify a user for the same deadline milestone. | Eliminates alert fatigue if cron runs multiple times. |
| `FR-NTF-03` | P0 | **Training Deadline Cadence & Overdue Status Flip:** Daily `lms:send-training-reminders` notifies non-completed `learner` assignments (`due_date <= today + 7d`) at `7, 1, 0` days before due date. Once past due, flips `AssignedModule.status = 'overdue'` and escalates: learner (Day 1, then every 7d), course staff (Day 3, then every 7d), manager & dept head (Day 7, then every 14d), and admins (Day 14, then every 14d). | Enforces progressive accountability from individual to executive oversight. |
| `FR-NTF-04` | P1 | **Certificate Renewal Reminder Cadence:** Daily `lms:send-certificate-renewal-reminders` notifies learners at `30, 7, 1, 0` days before expiry and weekly after expiry; course staff at `7, 0` days before and every 14d starting Day 7 expired; admins every 30d starting Day 30 expired. | Keeps expiring regulatory certifications visible to all stakeholders. |
| `FR-NTF-05` | P1 | **Manager & Department Head Resolution:** Escalation recipients resolve automatically via `user.manager`, `user.department.head`, and `module.department.head`, deduplicated by user ID. | Prevents duplicate notifications when the same person is both direct manager and department head. |

### 5.14 Analytics, Dashboards & Reporting (`FR-RPT`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-RPT-01` | P0 | **Role-Tailored Executive, Instructor & Learner Dashboards:** `DashboardController` renders KPI cards, 12-month completion charts (vs `80%` target), course health cards (`idle`, `attention`, `steady`, `doing_well`), upcoming 14-day learner deadlines, and top-3 recommended published courses. | Immediate situational awareness tailored to each persona without cross-role noise. |
| `FR-RPT-02` | P0 | **Filtered Reporting Console (`/reports`):** Admins (all modules) and `instructor` users (created/advised/assigned modules) inspect KPI cards, period-over-period trending courses (`Top 3`), daily/monthly enrolment trends, time-on-course, completion mix, department mix, learner × course time table (top 25), course metrics, quiz pass rates, and recent activity filtered by `from`/`to` (defaults to last 30 days, auto-swaps inverted dates), `module_id`, and `department_id`. | Unified management reporting across training operations (`LIM-02` documents `instructor_manager` exclusion). |
| `FR-RPT-03` | P0 | **Consistent CSV Report Export (`/reports/export`):** Exports `courses`, `learners`, or `quizzes` tables with UTF-8 BOM (`\xEF\xBB\xBF`) using exact data produced by `ReportController::index()` under active filters. | Guarantees spreadsheet exports match on-screen numbers 1-to-1 and open cleanly in Excel. |
| `FR-RPT-04` | P1 | **Instructor Actionable Insights Service:** `InstructorInsightsService` ranks top performers (`70% progress + 30% max quiz score`), aggregates pending queue counts (`lesson`, `completion`, `enrollment`, `retake`), and emits up to 6 prioritised action recommendations per instructor. | Guides instructors to bottlenecks (e.g., pending reviews, draft courses with learners, stalled learners). |
| `FR-RPT-05` | P2 | **Per-Module Learner Evaluations:** Instructors with `assign modules` view quiz breakdown and overall progress per enrolled learner via `/modules/{module}/evaluations` and `/modules/{module}/evaluations/{user}`. | Drill-down diagnostic view for tutoring and remediation. |

### 5.15 System Audit, Knowledge Base & Administration (`FR-GOV`)

| ID | Priority | Requirement | Business Owner / Acceptance Criteria |
| --- | --- | --- | --- |
| `FR-GOV-01` | P0 | **Immutable HTTP Mutation Audit Trail:** `LogActivity` middleware records all non-read requests (`POST`, `PUT`, `PATCH`, `DELETE`, excluding `login`, `password.*`, `notifications/*`, `logout`, `livewire/*`, `_ignition/*`, `sanctum/*`) in `activity_logs` with actor, route name, status code, sanitized inputs (stripping passwords/tokens), and IP address. Admins inspect and filter logs via `/admin/activity` (50/page). | Regulatory compliance and forensic accountability for administrative and approval actions. |
| `FR-GOV-02` | P1 | **Departmental Knowledge Repository:** Users with `manage knowledge` upload, edit, and delete knowledge documents (`max:5120` KB on `local` disk) linked to a `department_id` and `training_module_id`. Authenticated users search/filter by department/module and download files via `/knowledge`. | Central library for SOPs and reference guides (`LIM-14` notes unrestricted authenticated download across departments). |
| `FR-GOV-03` | P1 | **Admin Quick-Create & Maintenance Views:** `/admin/courses/create`, `/admin/enrollments`, and `/admin/certificates` provide dedicated operational entry points gated by `permission:manage modules`, `permission:assign modules`, and `permission:issue certificates`. | Clear operational navigation in the admin sidebar. |
| `FR-GOV-04` | P2 | **Learning History API & Portfolio Feed:** `LearningHistoryService` consolidates completed courses (via approved `ModuleCompletionApproval` or fallback `AssignedModule.status = 'completed'`), per-course time spent, and 8-week learning activity bars. | Portable evidence of workforce upskilling. |

---

## 6. Business Rules

The rules below are implemented directly in the service, controller, and database layers and govern institutional compliance, fair assessment, and data integrity.

| Rule ID | Business Rule Statement | Business Rationale | Enforcement Source |
| --- | --- | --- | --- |
| `BR-01` | **Task-Based Completion Denominator:** Course completion percentage equals `(approved_lessons + distinct_passed_quizzes) / (total_lessons + total_quizzes) * 100`, capped at `100.00%` (`0%` if zero tasks). | Prevents arbitrary weighting distortions between reading-heavy and quiz-heavy courses. | `ProgressService::compute()` |
| `BR-02` | **Approval Required for Lesson Credit:** Submitting a lesson marks `LessonCompletion.status = 'pending'` and yields **0%** progress credit until an authorised reviewer approves it (`status = 'approved'`). Rejecting an already-approved lesson drops progress back down. | Guarantees human verification where practical sign-off or supervision is required. | `LessonController::complete()`, `LessonCompletionController::approve()/reject()` |
| `BR-03` | **One Pass Credits the Quiz:** Passing a quiz once (`QuizAttempt.status = 'passed'`) permanently satisfies that quiz task for the active cycle regardless of subsequent attempts; multiple fails do not duplicate denominator weight. | Encourages mastery without distorting denominator math. | `ProgressService::compute()` |
| `BR-04` | **Enrolment Required for Analytics Persistence:** Viewing lessons or quizzes without an `AssignedModule` row (e.g., instructor or admin review) never creates `module_progress` or `learning_time_logs` rows. | Keeps completion rates, active time, and reports strictly accurate to enrolled learners. | `ProgressService::recalculate()`, `LearningTimeController::store()` |
| `BR-05` | **Separation of Duties — Admins Cannot Be Assigned or Self-Enrol as Learners:** Users with `admin` role are blocked from `AssignmentController` (`403`), `QuizController::take()/submit()`, `ModuleCompletionApprovalController::request()`, `UserController::enroll()`, and `LearningTimeController::store()`. | Maintains clean audit separation between system governance (`admin`) and learner execution (`learner`). | Controllers noted + `RolePermissionSeeder` |
| `BR-06` | **Enrolled-Only Quiz Access:** Only non-admin users holding role `learner` **and** an `AssignedModule` row may open (`take`) or `submit` a quiz. | Prevents accidental test pollution or score manipulation by staff. | `QuizController::take()`, `QuizController::submit()` |
| `BR-07` | **Draft Modules Hidden from Self-Enrolment:** Learners cannot self-enrol (`UserController::enroll`) or browse in `/discover` any module whose status is `draft` or `archived`. | Stops premature registration into unvetted curricula. | `DiscoverController::index()`, `UserController::enroll()` |
| `BR-08` | **No Duplicate Pending Requests or Enrolments:** Database unique constraint `(training_module_id, user_id)` on `assigned_modules` plus controller checks prevent duplicate enrolments or duplicate `pending` enrolment/completion/retake requests. | Protects queue hygiene and reporting counts. | Migrations + `UserController::enroll()` + `RetakeRequestController` |
| `BR-09` | **DAG Prerequisite Enforcement & Transitive Cycle Block:** A course cannot select itself or any dependent/ancestor that forms a transitive cycle (`PrerequisiteService::cycleRiskIds`). Self-enrolment requires all prerequisite courses completed (`ModuleCompletionApproval.approved` or `AssignedModule.completed`). | Prevents impossible deadlock chains in curriculum design. | `PrerequisiteService`, `TrainingModuleController` |
| `BR-10` | **Approval-Time Prerequisite Re-Check:** `EnrollmentApprovalController::approve` re-runs `PrerequisiteService::missingFor`; if prerequisites are no longer satisfied, the request is auto-rejected with explanation. | Ensures prerequisite compliance even when approvals are delayed. | `EnrollmentApprovalController::approve()` |
| `BR-11` | **Staff Override Capability on Direct Assignment:** Instructors assigning learners directly via `/modules/{module}/assign` may bypass prerequisite checks only by explicitly submitting `override_prerequisites = true` (logged in response notice). | Supports executive exceptions (e.g., documented prior certification). | `AssignmentController::assign()` |
| `BR-12` | **Sequential Module Progression Gate:** In `course_type = 'sequential'` modules, Lesson `N` requires every Lesson `1..N-1` to be `approved` AND its linked quizzes `passed`; module-level final quizzes (`lesson_id = null`) require all course lessons approved and all lesson quizzes passed. | Enforces ordered competency progression. | `LessonController::lessonIsUnlocked()`, `QuizController::quizIsUnlocked()` |
| `BR-13` | **Server-Enforced Quiz Timer Integrity:** Attempt `expires_at` is fixed server-side at `QuizAttemptService::start()`. Refreshing `/quizzes/{quiz}/take` resumes the open attempt without resetting `expires_at`. | Prevents client-side refresh timer exploits. | `QuizAttemptService::start()`, `openAttempt()` |
| `BR-14` | **Attempt Caps & Post-Fail Cooldown:** Submitted attempts count against `attempts_allowed` (`0` = unlimited). After a `failed` attempt, new starts are blocked until `submitted_at + cooldown_minutes` has elapsed. | Discourages blind guessing and encourages study between retakes. | `QuizAttemptService::attemptStatus()` |
| `BR-15` | **Mandatory Rejection Rationale:** Rejecting an enrolment request, lesson completion, course completion approval, or retake request requires a non-empty `reason` (`max:1000` chars). | Gives learners actionable remediation guidance and creates an audit trail. | Approval controllers (`reject()` / `decide()`) |
| `BR-16` | **Auto-Trigger of Course Completion Approval at 100%:** Approving the final pending lesson when `ProgressService` hits `100%` automatically creates a `pending` `ModuleCompletionApproval`. | Eliminates learner drop-off waiting to click "Request Completion". | `LessonCompletionController::openModuleReviewIfComplete()` |
| `BR-17` | **Required Coursework Gate on Manual Completion Request:** When `assignment_submission_required = true`, learner manual completion request requires at least one published assignment and `result = 'pass'` on **every** published `CourseAssignment`. | Ensures practical assessments are never skipped before credentialing. | `ModuleCompletionApprovalController::request()` |
| `BR-18` | **Single Active Peer Submission & Moderation Gate:** Each learner holds at most one `AssignmentSubmission` per `CourseAssignment` (`unique(course_assignment_id, learner_id)`). When `peer_review_enabled` is true, instructor pass/fail grading is blocked (`422`) until every assigned peer review is `approved` or `rejected` by the instructor. | Guarantees quality control on peer evaluations before final grade release. | `AssignmentWorkController::submit()/grade()` |
| `BR-19` | **Automatic Peer-to-Instructor Promotion:** As soon as the last pending `PeerReview` on a submission is submitted, the submission moves automatically from `peer_review` to `instructor_review`. If zero eligible peers exist at submit time, the submission goes straight to `instructor_review`. | Prevents submissions getting stuck when cohorts are small. | `NotificationService::peerFeedbackSubmitted()`, `AssignmentWorkController::submit()` |
| `BR-20` | **Annual Sequential Certificate Numbering:** Certificates receive `EEC-YYYY-NNNN` numbers ordered within calendar year `YYYY`, guaranteed unique by DB unique index plus collision-increment loop. | Provides tamper-evident, audit-sortable credential identifiers. | `CertificateService::nextNumber()` |
| `BR-21` | **Per-Cycle Credential Uniqueness:** Only one certificate can exist per `(user_id, training_module_id, cycle_number)`. Issuing for Cycle 2+ requires incrementing `cycle_number` via renewal. | Prevents duplicate certificates within the same training cycle. | `certificates_user_module_cycle_unique` + `CertificateController::issue()` |
| `BR-22` | **Issuer Signature Precedence:** Printed PDF certificates display the issuing instructor's uploaded signature image when present on `public` disk, falling back to `Setting::SIGNATURE_PATH`. | Maintains signatory authenticity on printed credentials. | `CertificateService::signatureDataUri()` |
| `BR-23` | **Revocation Sovereignty:** Only `admin` or the user recorded in `certificates.issued_by` may revoke/delete a certificate. | Prevents instructors from revoking credentials issued by peers or admins. | `CertificateController::destroy()` |
| `BR-24` | **One-Time Atomic Renewal per Certificate:** `certificate_renewals.certificate_id` is unique and processed inside a `DB::transaction` with `lockForUpdate()`. Superseded certificates (where a newer certificate exists for the same user + module) are skipped cleanly. | Prevents double-resetting a learner's progress if the cron job runs concurrently or repeatedly. | `WorkflowReminderService::processCertificateRenewal()` |
| `BR-25` | **Renewal Snapshot Preservation & Cycle Reset:** Renewing a `completed` enrolment saves `progress_snapshot` on `certificate_renewals`, clears active cycle completions/attempts/answers/approvals/retakes, increments `cycle_number`, sets `status = 'assigned'`, and sets `due_date = max(valid_until, today)`. | Maintains full historical compliance proof while forcing genuine recertification work. | `WorkflowReminderService::resetCycleProgress()` |
| `BR-26` | **Automated Deadline Escalation Schedule:** Pre-due learner notices trigger at `7, 1, 0` days. Overdue flips status to `'overdue'` and escalates at Day `1` (learner, then every 7d), Day `3` (course staff, then every 7d), Day `7` (manager & dept head, then every 14d), Day `14` (admins, then every 14d). | Balances learner autonomy with timely management intervention. | `WorkflowReminderService::sendTrainingReminders()` |
| `BR-27` | **Notification Idempotency Guarantee:** Every automated reminder/escalation inserts `(user_id, event_key)` into `workflow_notification_deliveries` before dispatching. | Prevents spam from scheduler retries. | `NotificationService::deliverOnce()` |
| `BR-28` | **Department Head Role Constraint:** Only `instructor` or `instructor_manager` users **without** the `learner` role may be appointed `department_head_id`. | Keeps departmental escalation targets non-learner staff. | `DepartmentController::departmentHeadRoleRule()` |
| `BR-29` | **Heartbeat Time-Cap Protection:** `/api/learning-time` rejects any heartbeat outside `1–300` seconds and keys totals by `(user_id, training_module_id, lesson_id, tracked_on)`. | Limits client-side inflation of active time logs. | `LearningTimeController::store()` |
| `BR-30` | **Course Deletion Restrictions via Category & Protected Admin Role:** Categories with existing modules cannot be deleted; `admin` role cannot be renamed or deleted; roles with users cannot be deleted. | Prevents breaking foreign keys and RBAC lockout. | `CategoryController::destroy()`, `RoleController` |
| `BR-31` | **CSV Inverted Date-Range Tolerance:** `/reports` automatically swaps `from` and `to` if `from > to`, defaulting to a 30-day window (`now()->subDays(29)` to `now()`). | Improves manager UX by avoiding error screens on reversed date pickers. | `ReportController::resolveRange()` |
| `BR-32` | **Report Trend Granularity Switch:** Daily buckets are plotted for windows `<= 62` days; monthly buckets (`M Y`) for windows `> 62` days, gap-filled with zeros. | Keeps charts readable across both weekly reviews and annual audits. | `ReportController::index()`, `buildTrend()` |
| `BR-33` | **Dashboard Target Benchmark (`80%`):** Organisation and learner completion gauges benchmark against `DashboardAnalyticsService::TARGET = 80%` over a rolling 12-month window (`MONTHS = 12`). | Establishes a consistent institutional KPI target. | `DashboardAnalyticsService` |
| `BR-34` | **Instructor Top-Performer Composite Score:** Learner rank weights `70% avg_progress + 30% avg_best_quiz_score` (or `100% avg_progress` if the instructor's courses have no quizzes). | Rewards steady course completion alongside exam mastery. | `InstructorInsightsService::buildTopPerformer()` |
| `BR-35` | **Lesson Edit Sovereignty:** Course ownership (`ModuleAccess::canManage`) alone does **not** permit editing lessons authored by another instructor; edits require `Lesson.created_by === user`, `Lesson.created_by === null` (legacy), course advisor, or `admin`. | Protects faculty IP and multi-author accountability within shared courses. | `Lesson::canBeEditedBy()` |

---

## 7. Core Workflows

### 7.1 Course Authoring & Three-Step Template Flow

```mermaid
flowchart LR
    A["Author chooses Manual vs Template"] --> B{"Manual Builder"}
    A --> C{"3-Step CSV Template"}
    B --> D["Set metadata, advisors, prereqs (BFS cycle-checked), PDFs/Videos"]
    C --> C1["Step 1: Define metadata + Lesson/Quiz skeleton in session"]
    C1 --> C2["Step 2: Download pre-filled UTF-8 BOM CSV"]
    C2 --> C3["Step 3: Upload CSV + batch media (DB Transaction)"]
    D --> E["Status: draft"]
    C3 --> E
    E --> F["Publish (/modules/{id}/publish)"]
    F --> G["Visible in Learner /discover Catalogue"]
```

### 7.2 Enrolment, Prerequisite Gate & Approval Workflow

```mermaid
flowchart TD
    S["Published Course"] --> P{"Path?"}
    P -- "Learner /discover" --> R["Check not enrolled & no pending request"]
    R --> PR1{"PrerequisiteService::missingFor() empty?"}
    PR1 -- "No" --> BLK["Blocked: Locked tab with missing list"]
    PR1 -- "Yes" --> REQ["Create EnrollmentRequest (pending) + Notify Creator/Advisors/Admins"]
    REQ --> REV{"Reviewer Approves?"}
    REV -- "Reject (reason required)" --> REJ["EnrollmentRequest = rejected + Notify Learner"]
    REV -- "Approve" --> PR2{"Re-check prerequisites at approval time"}
    PR2 -- "Missing" --> AUTO_REJ["Auto-Reject + Notify Learner"]
    PR2 -- "Satisfied" --> ENR["AssignedModule created + Progress initialised (0%) + Notify Learner"]
    P -- "Instructor Assign" --> OV{"Prerequisites missing?"}
    OV -- "Yes & no override" --> ERR["Blocked with Override checkbox option"]
    OV -- "No or override checked" --> ENR
```

### 7.3 Sequential Learning, Quiz Sitting & Completion Sign-Off Workflow

```mermaid
flowchart TD
    E["Enrolled Learner (assigned / in_progress)"] --> L["Open Lesson + Active Time Heartbeats (1-300s)"]
    L --> SUB["Submit Lesson Completion (status = pending)"]
    SUB --> REV{"Instructor / Scoped Reviewer Decides"}
    REV -- "Reject (reason required)" --> LREJ["LessonCompletion = rejected -> Resubmit"]
    REV -- "Approve" --> LAPP["LessonCompletion = approved -> ProgressService::recalculate()"]
    LAPP --> QZ{"Linked / Final Quiz Exists?"}
    QZ -- "Yes" --> QTAKE["QuizAttemptService::start() (server expires_at, cooldown & cap check)"]
    QTAKE --> QSUB["Submit Answers -> Auto-grade MCQ"]
    QSUB -- "Failed (< passing_score)" --> CD["Cooldown wait or Request Retake"]
    QSUB -- "Passed" --> CHK100
    QZ -- "No" --> CHK100{"All tasks = 100%?"}
    CHK100 -- "Yes (via Lesson Approve)" --> AUTO["Auto-create ModuleCompletionApproval (pending)"]
    CHK100 -- "Manual Request (+ Required Assignments = pass)" --> AUTO
    AUTO --> SIGN{"Scoped Reviewer Approves Completion?"}
    SIGN -- "Reject (reason)" --> MREJ["Approval = rejected -> Learner remediates & re-requests"]
    SIGN -- "Approve (+ optional valid_until)" --> DONE["AssignedModule = completed -> Progress = 100% -> CertificateService::issue() -> EEC-YYYY-NNNN PDF"]
```

### 7.4 Credential Renewal Lifecycle (Cycle `N` -> Cycle `N+1`)

```mermaid
flowchart LR
    C["Issued Certificate (valid_until <= today + 30d)"] --> CRON["Daily 08:05 Cron: sendCertificateRenewalReminders"]
    CRON --> SUP{"Newer certificate exists for user+module?"}
    SUP -- "Yes" --> SKIP["Skip superseded certificate"]
    SUP -- "No" --> TX["DB Transaction + lockForUpdate() on Certificate"]
    TX --> DONE_CHK{"CertificateRenewal already exists?"}
    DONE_CHK -- "Yes" --> REM["Evaluate Expiry Cadence & Notify via Ledger"]
    DONE_CHK -- "No" --> ASGN{"Existing AssignedModule state?"}
    ASGN -- "None" --> NEW_CYC["Create AssignedModule (cycle >= 2, status=assigned)"]
    ASGN -- "Completed" --> RST["Save progress_snapshot -> Delete Cycle N completions/attempts/approvals -> Increment cycle_number -> status=assigned"]
    ASGN -- "In Progress / Assigned" --> TIGHT["Record already_enrolled -> Tighten due_date if needed"]
    NEW_CYC --> REM
    RST --> REM
    TIGHT --> REM
```

### 7.5 Applied Coursework & Peer Review Workflow

```mermaid
stateDiagram-v2
    [*] --> PublishedAssignment: "Instructor creates assignment (due_at > now)"
    PublishedAssignment --> PeerReview: "Learner submits file & peer_review_enabled + peers exist"
    PublishedAssignment --> InstructorReview: "Learner submits file & no peers/peer_review disabled"
    PeerReview --> InstructorReview: "All assigned PeerReviews submitted"
    PeerReview --> PeerReview: "Instructor moderates PeerReview (approved/rejected)"
    InstructorReview --> Passed: "All peers moderated & Instructor grades pass"
    InstructorReview --> Failed: "All peers moderated & Instructor grades fail"
    Failed --> PeerReview: "Learner resubmits before due_at (clears old file & peers)"
```

---

## 8. Data Model

Across **55 migration files** in `database/migrations/`, the application provisions **37 database tables** (31 domain tables + 6 Laravel/Spatie infrastructure tables).

### 8.1 Domain Entity Summary & Key Constraints

| Domain Area | Table | Key Columns & Purpose | Uniqueness / Integrity Constraints |
| --- | --- | --- | --- |
| **Identity & RBAC** | `users` | `employee_id`, `first_name`, `last_name`, `name`, `email`, `password` (nullable), `department_id`, `manager_id`, `job_title`, `phone`, `office_location`, `employment_type`, `hire_date`, `signature_path` | `unique(email)`, `unique(employee_id)` |
| | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Spatie RBAC tables powering middleware & policy checks | `unique(name, guard_name)` |
| | `user_has_role` | Legacy/reporting mirror of user role mapping (`user_id`, `role_id`) synced by `UserController` | `unique(user_id, role_id)` |
| **Organisation & Config** | `departments` | `name`, `location`, `department_head_id` | `unique(name)` |
| | `categories` | `name`, `description` | `unique(name)` |
| | `settings` | Key-value branding & configuration store (`org_name`, `logo_path`, `signature_path`, colours) | `unique(key)` |
| | `knowledge_files` | `title`, `description`, `file_path`, `uploaded_by`, `department_id`, `training_module_id` | FK references to user, dept, module |
| **Course Catalogue & Content** | `training_modules` | `title`, `category_id`, `department_id`, `created_by`, `status`, `course_type`, guide fields, `assignment_submission_required`, `peer_feedback_required` | Supports `sequential`/`free` & `draft`/`published`/`archived` |
| | `module_advisors` | Co-instructor / advisor pivot (`training_module_id`, `user_id`, `assigned_by`) | `unique(training_module_id, user_id)` |
| | `module_prerequisites` | Directed prerequisite graph (`training_module_id`, `prerequisite_module_id`) | `unique(training_module_id, prerequisite_module_id)` |
| | `lessons` | `training_module_id`, `created_by`, `title`, `content`, `youtube_link`, `youtube_links`, `order`, `estimated_minutes` | Ordered within module |
| | `media_items` | Polymorphic attachments (`mediable_type`, `mediable_id`, `kind`, `title`, `file_path`, `mime_type`, `file_size`) | Cascade cleanup on owner delete via `MediaService` |
| **Assessments** | `quizzes` | `training_module_id`, `lesson_id` (nullable), `title`, `passing_score`, `time_limit_minutes`, `attempts_allowed`, `cooldown_minutes`, `shuffle_questions`, `shuffle_options` | Nullable `lesson_id` marks module final quiz |
| | `questions` | `quiz_id`, `question`, `points` | Zero-option question = written (`short`) |
| | `question_options` | `question_id`, `option_text`, `is_correct` | Belongs to MCQ question |
| | `quiz_attempts` | `user_id`, `quiz_id`, `score`, `status` (`in_progress`/`passed`/`failed`), `started_at`, `expires_at`, `submitted_at` | Tracks open sitting & attempt counts |
| | `user_answers` | `user_id`, `question_id`, `selected_option_id`, `text_answer`, `points_awarded`, `is_graded` | Latest answer per user+question |
| **Enrolment, Progress & Time** | `assigned_modules` | `training_module_id`, `user_id`, `assigned_by`, `due_date`, `status` (`assigned`/`in_progress`/`completed`/`overdue`), `cycle_number` | `unique(training_module_id, user_id)` |
| | `enrollment_requests` | `training_module_id`, `user_id`, `status`, `decided_by`, `decided_at`, `decision_reason` | Stores full approval/rejection history |
| | `module_progress` | `training_module_id`, `user_id`, `completed_lessons`, `total_lessons`, `percentage`, `first_opened_at`, `last_accessed_at` | `unique(training_module_id, user_id)` |
| | `lesson_completions` | `user_id`, `training_module_id`, `lesson_id`, `status` (`pending`/`approved`/`rejected`), `reviewed_by`, `reviewed_at`, `rejection_reason` | `unique(user_id, lesson_id)` |
| | `learning_time_logs` | `user_id`, `training_module_id`, `lesson_id`, `tracked_on`, `seconds` | `unique(user_id, training_module_id, lesson_id, tracked_on)` |
| | `module_completion_approvals` | `training_module_id`, `user_id`, `status`, `approved_by`, `approved_at`, `notes` | `unique(training_module_id, user_id)` |
| | `retake_requests` | Polymorphic (`requestable_type`, `requestable_id`), `user_id`, `status`, `reason`, `approved_by`, `approved_at`, `decision_reason` | `unique(user_id, requestable_type, requestable_id, status)` (`unique_pending_request`) |
| **Coursework & Peer Review** | `course_assignments` | `training_module_id`, `created_by`, `title`, `instructions`, `attachment_path`, `due_at`, `peer_review_enabled`, `peer_reviews_required`, `allowed_extensions` | Requires module coursework flags |
| | `assignment_submissions` | `course_assignment_id`, `learner_id`, `file_path`, `original_filename`, `file_size`, `learner_note`, `status`, `result` (`pass`/`fail`), `instructor_feedback`, `reviewed_by`, `reviewed_at` | `unique(course_assignment_id, learner_id)` |
| | `peer_reviews` | `assignment_submission_id`, `reviewer_id`, `feedback`, `status`, `reviewed_by_instructor`, `instructor_note`, `instructor_reviewed_at` | `unique(assignment_submission_id, reviewer_id)` |
| | `assignment_discussions`, `assignment_discussion_comments` | Threaded cohort & submission discussions (`parent_comment_id` self-reference) | Cascading thread structure |
| **Credentials & Renewals** | `certificates` | `certificate_number`, `user_id`, `training_module_id`, `cycle_number`, `issued_by`, `issued_at`, `valid_until`, `file_path` | `unique(certificate_number)`, `unique(user_id, training_module_id, cycle_number)` |
| | `certificate_renewals` | `certificate_id`, `assigned_module_id`, `user_id`, `training_module_id`, `previous_cycle_number`, `new_cycle_number`, `action`, `progress_snapshot`, `triggered_on` | `unique(certificate_id)` |
| **Notifications & Platform** | `notifications` | Laravel database notifications (`uuid`, `notifiable`, `data`, `read_at`) | Standard Laravel notification schema |
| | `workflow_notification_deliveries` | Idempotency ledger (`user_id`, `event_key`, `channel`, `sent_at`) | `unique(user_id, event_key)` |
| | `activity_logs` | `user_id`, `action`, `description`, `meta` (JSON), `ip_address`, `created_at` | Populated by `LogActivity` middleware |
| | Infrastructure tables | `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Standard Laravel runtime tables |

---

## 9. Non-Functional Requirements

| Category | ID | Requirement & Observed As-Built Implementation |
| --- | --- | --- |
| **Security & Privacy** | `NFR-SEC-01` | Sensitive credentials (`password`, `password_confirmation`, `current_password`, `token`) are scrubbed recursively before writing request payloads to `activity_logs` (`LogActivity::sanitize`). |
| | `NFR-SEC-02` | Private operational documents (submitted coursework deliverables, assignment briefs, departmental knowledge files) are stored on the non-public `local` filesystem disk and streamed only after route/controller authorisation checks. |
| | `NFR-SEC-03` | Public verification pages (`/verify/{number}`) emit `X-Robots-Tag: noindex, nofollow` to prevent search engine indexing of individual learner credential records. |
| | `NFR-SEC-04` | Passwords are stored using Laravel's `Hash::make` (bcrypt/argon per config) and validated with `Rules\Password::defaults()` on registration/reset or `min:8` on admin user provisioning. |
| | `NFR-SEC-05` | CSRF protection (`@csrf`), Blade escaping, and Eloquent parameterised queries protect state mutations and search filters across web forms. *(Action items noted in `Section 13` for missing per-course guards on specific routes.)* |
| **Performance & Efficiency** | `NFR-PRF-01` | List views paginate server-side (`8` cards in `/discover`, `10` rows in `/modules` & `/certificates` & `/knowledge`, `15` rows in approval queues, `20` rows in `/departments`, `/categories`, `/certificates/manage`, `/notifications`, and `50` rows in `/admin/activity`). |
| | `NFR-PRF-02` | Learning-time telemetry uses daily bucket upserts (`firstOrCreate` + atomic `increment`) so frequent UI heartbeats never bloat table row counts. |
| | `NFR-PRF-03` | Upload ceilings prevent resource exhaustion: PDFs capped at 10 MB (`max:20` files), videos at 30 MB (`max:10`), template media batch at 100 MB (`max:40`), coursework attachments at 20 MB, knowledge files at 5 MB, template CSV at 5 MB. |
| **Reliability & Integrity** | `NFR-REL-01` | Multi-entity operations (3-step template module creation and certificate renewal reset) execute inside `DB::transaction` with rollback on failure and pessimistic row locking (`lockForUpdate`) during renewals. |
| | `NFR-REL-02` | Scheduled console jobs (`lms:send-training-reminders`, `lms:send-certificate-renewal-reminders`) enforce `withoutOverlapping()` to prevent concurrent cron collisions, backed by `workflow_notification_deliveries` deduplication. |
| | `NFR-REL-03` | Missing certificate PDFs on `public` disk are automatically regenerated from database state when requested for `view` or `download`. |
| **Usability & Brand Experience** | `NFR-USE-01` | Institutional colour system (`#28aeb8` EEC light-blue/teal palette across Welcome, Login, Sidebar, Top Navbar, and Certificates) delivers visual consistency; packed long-form descriptions use client-side progressive disclosure (`Read more` / `Show less` on module overview & guide). |
| | `NFR-USE-02` | CSV exports (`/reports/export` and template downloads) prepend a UTF-8 BOM (`\xEF\xBB\xBF`) so non-ASCII characters open correctly in Microsoft Excel. |
| **Maintainability** | `NFR-MNT-01` | Business logic is consolidated in dedicated service classes (`ProgressService`, `PrerequisiteService`, `CertificateService`, `QuizAttemptService`, `WorkflowReminderService`, `NotificationService`, `DashboardAnalyticsService`, `InstructorInsightsService`, `LearningHistoryService`, `MediaService`) with separation from thin Blade views. |

---

## 10. Metric and KPI Definitions

Every metric displayed on dashboards, reports, and evaluations follows an exact code-verified formula:

| Metric | Consumer | Exact Formula / Rule | Source |
| --- | --- | --- | --- |
| **Module Progress (%)** | Learner player, progress API, dashboards, reports | `total_tasks = total_lessons + total_quizzes`; `completed_tasks = approved_lessons + distinct_passed_quizzes`; `percentage = min(100.0, round(completed_tasks / total_tasks * 100, 2))` (`0.0` if `total_tasks === 0`). | `ProgressService::compute()` |
| **Completion Rate (%)** | Admin Dashboard, Reports (`/reports`) | `min(100.0, round(completed_enrollments / total_enrollments * 100, 1))` where `completed_enrollments` counts `module_progress` rows backed by `assigned_modules` with `percentage >= 100` and `total_enrollments` counts `assigned_modules` rows. Denominator is **per enrolment**, not per unique user. | `DashboardAnalyticsService::enrolledOnly()`, `ReportController::index()` |
| **Average Progress (%)** | Reports, Assignment Overview | `round(AVG(module_progress.percentage), 1)` across enrolled rows (`module_progress` joined/scoped to `assigned_modules`). | `ReportController::index()`, `AssignmentController::index()` |
| **Completion Mix** | Dashboard & Report Donut Charts | `completed` (`percentage >= 100`), `in_progress` (`0 < percentage < 100`), `not_started` (`max(total_enrollments - (completed + in_progress), 0)`). Note: rows with `0%` but a `first_opened_at` count in `not_started` by percentage buckets until first task approval/pass. | `DashboardAnalyticsService`, `ReportController::index()` |
| **Period-over-Period Trending Growth (%)** | Reports Top 3 Trending Courses | For selected window of `D` days (`max(diffInDays + 1, 1)`): compares enrolments created in `[from, to]` (`current`) vs immediately preceding `D` days (`previous`). `growth = previous > 0 ? round(((current - previous) / previous) * 100, 1) : (current > 0 ? 100.0 : 0.0)`. Ranked by `[growth, current]` descending, top 3. | `ReportController::index()` |
| **Quiz Pass Rate (%) & Avg Score** | Reports Quiz Table, Quizzes Index | Across **submitted** attempts (`submitted_at IS NOT NULL`) in date range: `pass_rate = round(passed_attempts / total_attempts * 100, 1)`; `avg_score = round(AVG(score), 1)`. | `ReportController::index()`, `QuizController::index()` |
| **Instructor Course Health Verdict** | Instructor Dashboard Course Cards | `idle` if `0` learners; `attention` if `pendingReviews > 0` OR `status !== 'published'` OR `completionRate < 25%`; `doing_well` if `completionRate >= 60%`; otherwise `steady`. | `InstructorInsightsService::verdict()` |
| **Top Performer Score** | Instructor Dashboard | For learners enrolled across the instructor's managed modules: `best_quiz` averages `MAX(score)` per `(user_id, quiz_id)`; `composite = (quizCount > 0) ? (0.7 * avg_progress + 0.3 * avg_quiz) : avg_progress`. Ties broken by `completed_courses`, then `avg_progress`, then `active_seconds`. | `InstructorInsightsService::buildTopPerformer()` |
| **Active Learning Time (Hours / Mins)** | Reports & Learner Profile | Sum of `learning_time_logs.seconds` divided by `3600` (rounded 2 decimals for CSV hours) or `60` for avg minutes per learner (`total_seconds / enrolled_learners / 60`). | `ReportController::export()`, `LearningHistoryService` |
| **Quiz MCQ Percentage** | Quiz Submission | `totalAutoPoints = SUM(points for questions with options.count > 0)`; `percentageAuto = totalAutoPoints > 0 ? round((earnedPoints / totalAutoPoints) * 100) : null`. Passed when `percentageAuto >= quiz.passing_score`. | `QuizController::submit()` |
| **Upcoming Deadlines Horizon** | Learner Dashboard & Training Cron | Dashboard highlights non-completed assignments due within **14 days** (excluding `progress >= 100%` or pending module completion approval); reminder cron operates within **7 days** pre-due (`[7, 1, 0]`). | `DashboardAnalyticsService`, `WorkflowReminderService` |

---

## 11. Operations, Batch Jobs, and Route Inventory

### 11.1 Scheduled Artisan Commands (`routes/console.php`)

| Command Signature | Schedule | Overlap Guard | Purpose |
| --- | --- | --- | --- |
| `lms:send-training-reminders` | Daily at `08:00` | `withoutOverlapping()` | Sends `[7, 1, 0]`-day due-soon notices, transitions past-due assignments to `'overdue'`, and escalates overdue notices across learners, instructors, managers/dept heads, and admins. |
| `lms:send-certificate-renewal-reminders` | Daily at `08:05` | `withoutOverlapping()` | Triggers one-time cycle renewals (`<= 30d` before `valid_until`), resets Cycle N progress while snapshotting history, and dispatches expiry reminders/escalations. |
| `lms:recalculate-progress` | Manual CLI (`--module=ID`, `--prune`) | N/A | Rebuilds `module_progress` from approved lessons and passed quizzes across all or one module; optionally deletes progress rows with no matching enrolment. |

### 11.2 Operational Environment Requirements

| Dependency | Requirement & Verification Check |
| --- | --- |
| **Scheduler Cron** | Production server MUST run `* * * * * php artisan schedule:run` every minute, otherwise automated renewals (`08:05`) and overdue reminders (`08:00`) will never execute. |
| **Public Storage Symlink** | `php artisan storage:link` must link `public/storage` to `storage/app/public` so uploaded EEC branding logos (`/storage/branding/...`), course media, and certificate assets render in browsers and DomPDF. |
| **Private Storage Disk** | `storage/app/private` (`local` disk) stores submitted coursework files, assignment briefs, and knowledge documents — ensure persistent backup coverage alongside DB backups. |
| **Mail & OAuth Config** | Password reset flows, CSV import reset invitations, and external Microsoft/Google SSO require valid `MAIL_*`, `MICROSOFT_*`, and `GOOGLE_*` keys in `.env` plus `laravel/socialite` (and Microsoft Socialite provider if using Azure AD). |

### 11.3 Route Inventory Summary (`routes/web.php` & `routes/auth.php`)

| Domain | Endpoints & HTTP Methods | Key Guards / Middleware |
| --- | --- | --- |
| **Public & Verification** | `GET /` (`home`), `GET /verify/{number}` (`certificates.verify`), guest auth routes (`/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/auth/sso/{provider}/redirect`, `/auth/sso/{provider}/callback`) | Unauthenticated / `guest` |
| **Dashboards & Reports** | `GET /dashboard`, `GET /reports`, `GET /reports/export`, `POST /api/learning-time`, `GET/PATCH/DELETE /profile`, `GET /profile/history` | `auth` (+ `admin\|instructor` on reports) |
| **Courses & Template Builder** | Resource `/modules` + `GET /modules/create/manual`, `GET/POST /modules/create/template`, `GET /modules/create/template/download`, `POST /modules/create/template/store`, `POST /modules/{module}/publish`, `GET /discover` | `permission:manage modules` (except index/show & discover) |
| **Lessons & Quizzes** | `GET /lessons`, `GET/POST/PUT/DELETE` lesson routes, `GET /modules/{module}/lessons/{lesson}`, `POST .../complete`; `quizzes` CRUD + `take`, `submit`, `results`, question add/delete, `POST /answers/{answer}/grade` | `manage lessons` / `manage quizzes` (read/attempt routes open to auth, role-checked in controller) |
| **Enrolment & Queues** | `GET /modules/{module}/assign`, `POST /modules/{module}/assign`, `POST /modules/{module}/enroll`, `GET /my-enrollments`, `GET /my-progress`, `GET /api/my-progress`, `GET /assignments/overview`, `/enrollment-approvals` (`index/approve/reject`), `/retake-requests` (`index/store/approve/reject/update`), `/lesson-approvals` & `/lesson-completions/{id}/approve|reject`, `/module-approvals` (`index/request/approve/reject`) | Mixed permission/role guards (`Section 4.2`, see gaps in `Section 13`) |
| **Applied Coursework** | `/modules/{module}/work` (`index/store`), `/coursework/{assignment}` (`show/submit/discuss/instructorReview/brief`), `/coursework/submissions/{submission}` (`grade/download`), `/coursework/peer-reviews/{peerReview}` (`review/moderate`), `/coursework/discussions/{discussion}/comments` | Enrolled checks & `ModuleAccess::canAssignLearners` |
| **Certificates & Branding** | `GET /certificates`, `GET /certificates/manage`, `POST /certificates/issue/{user}/{module}`, `GET /certificates/{certificate}/view|download`, `DELETE /certificates/{certificate}`, `GET/PUT /admin/branding`, `POST/DELETE /admin/branding/signatures/{user}` | `view certificates`, `issue certificates`, `role:admin` |
| **Users, Governance & Admin** | Resources `/users`, `/departments`, `/categories`, `/roles`, `/knowledge`, `GET /users/template/{extension?}`, `POST /users/import`, `GET /admin/activity`, `GET /admin/courses/create`, `GET /admin/enrollments`, `GET /admin/certificates`, `/notifications` (`index/unread/open/read/read-all`) | `manage users`, `manage modules`, `role:admin`, `manage knowledge` |

---

## 12. Business Developer Assessment: Value Realisation & Readiness Gates

From a **Business Developer perspective**, EEC-LMS already delivers strong institutional differentiators — cycle-based credential renewals with historical audit snapshots, verifiable `EEC-YYYY-NNNN` public certificates, zero-cheat server-timed quizzes, task-fair progress accounting, and peer-moderated coursework. However, **go-live credibility with institutional clients, training directors, and external compliance auditors depends on closing targeted governance gaps before general rollout**.

### 12.1 Commercial & Operational Value Pillars

1. **Audit-Ready Compliance Engine:** Automated renewals (`BR-24`/`BR-25`), escalation cadences (`BR-26`), `LogActivity` audit trails, and `/verify/{number}` QR/serial verification position EEC-LMS as a compliance-grade platform rather than a basic video library.
2. **Low Administrative Overhead:** The 3-step CSV Course Template builder and Bulk User CSV import allow rapid onboarding of new training cohorts and departments without dedicated IT engineering support.
3. **Flexible Pedagogical Support:** Co-existence of `sequential` locked curricula and `free` self-paced courses, paired with peer-reviewed practical coursework, fits both regulated engineering/safety training and management workshops.

### 12.2 Recommended Go-Live Readiness Gates

| Gate | Scope | Current Readiness | Business Decision Required Before Launch |
| --- | --- | --- | --- |
| **Gate A — Access & Tenant Hygiene** | Self-registration (`LIM-01`), lesson approval scoping (`LIM-03`), retake scoping (`LIM-06`), legacy `complete()` (`LIM-08`), questionbank scoping (`LIM-09`) | **Action Needed (`P0`)** | Restrict or approve `/register` for external/public visitors; add object-level course scoping to `LessonCompletionController`, `RetakeRequestController`, `QuestionController`, and `AssignmentController::complete()`. |
| **Gate B — Assessment Completeness** | Written-only quizzes (`LIM-04`), manual grade score sync (`LIM-09`) | **Conditional (`P0` if using written-only quizzes)** | Restrict launches to MCQ-backed quizzes OR implement `QuizAttempt` recording & score recalculation when short answers are graded. |
| **Gate C — Manager Visibility** | `instructor_manager` blocked from `/reports` (`LIM-02`) | **Action Needed (`P1`)** | Either allow `instructor_manager` into `/reports` scoped to `managedModuleIds` or document executive reporting ownership cleanly under `instructor` / `admin`. |
| **Gate D — Operational Verification** | Cron jobs (`schedule:run`), `storage:link`, SMTP mail, optional SSO env vars (`LIM-20`) | **Environment Setup (`P0`)** | Complete pre-go-live UAT sign-off (`docs/UAT-Test-Script-EEC-LMS.md`) across all 4 roles on staging/production environment. |

---

## 13. Known Limitations and Gaps

Every limitation below has been **directly verified against the current source code**. No code has been altered during documentation; these items serve as the prioritised engineering & governance backlog alongside UAT risk mitigations.

| ID | Severity | Limitation / As-Built Finding | Business Risk & Impact | Verified Code Location |
| --- | --- | --- | --- | --- |
| `LIM-01` | **High** | **Open Public Self-Registration (`/register`):** Any visitor can create an account at `/register`, which automatically assigns the `learner` role and logs them in immediately with `department_id = null` and no admin verification or domain restriction. | Unauthorised external users can enter `/discover`, inspect internal course titles/descriptions, submit enrolment requests, and download Knowledge Files (`LIM-14`). | `routes/auth.php`, `RegisteredUserController::store()` |
| `LIM-02` | **High** | **`instructor_manager` Blocked from Reports:** `ReportController::__construct()` checks `$user->hasRole('admin') \|\| $user->hasRole('instructor')`, returning `403` to `instructor_manager` users even though they manage courses and appear in dashboard/sidebar permission matrices. | Training managers cannot export CSV performance reports or view time/completion KPIs for their courses. | `ReportController::__construct()` (L32-41) |
| `LIM-03` | **High** | **Lesson Approval Decisions Lack Per-Course Ownership Scoping:** While `LessonCompletionController::index()` filters rows to `managedModuleIds()`, `approve()` and `reject()` only check generic permissions (`manage users\|manage modules\|assign modules\|issue certificates`) and do **not** call an `authorizeReviewer` helper. | An instructor with `manage modules` could issue a crafted `PATCH` request to approve or reject a lesson completion belonging to another instructor's course. | `LessonCompletionController::approve()/reject()` (L116-169) |
| `LIM-04` | **High** | **Written-Answer-Only Quizzes Never Record Completion:** In `QuizController::submit()`, when a quiz has zero MCQ options (`$totalAutoPoints === 0`), `$percentageAuto` is `null` and the `if ($percentageAuto !== null)` block is skipped — no `QuizAttempt` row is created, `ProgressService::recalculate()` never runs, and the learner remains permanently stuck below 100%. | Courses containing essay/short-answer-only quizzes can never be completed by learners. | `QuizController::submit()` (L433-453) |
| `LIM-05` | **High** | **Auto-Opened Completion Review Bypasses Required Coursework Check:** When the last lesson is approved and task progress hits 100%, `LessonCompletionController::openModuleReviewIfComplete()` immediately creates a `pending` `ModuleCompletionApproval` **without** checking `$module->assignment_submission_required` or passed `CourseAssignment` submissions (unlike `ModuleCompletionApprovalController::request()`). | A reviewer may see and approve a completion request and issue a certificate before the learner passes mandatory practical coursework. | `LessonCompletionController::openModuleReviewIfComplete()` (L174-198) |
| `LIM-06` | **High** | **Retake Requests Lack Controller Access & Course Scoping:** `RetakeRequestController` defines no middleware on `index()` or `store()`: any authenticated user can hit `GET /retake-requests` or `POST /retake-requests` for arbitrary IDs without an enrolment check, and `approve()`/`reject()` check generic `manage users\|assign modules` permissions without verifying the reviewer manages the target course. | Learners see an empty queue UI URL directly; peer instructors can approve/reject retakes on courses they do not own. | `RetakeRequestController.php` (L12-189) |
| `LIM-07` | **Medium** | **Retake Reset Is Incomplete for Quizzes & Courses:** Approving a `Quiz` retake deletes `UserAnswer` rows (filtering `question_id` across user answers) **without** deleting or resetting `QuizAttempt` rows counted by `attempts_allowed` and `ProgressService`; approving a `TrainingModule` retake only resets `AssignedModule.status = 'in_progress'` without clearing `LessonCompletion` or `QuizAttempt` rows. | Learners blocked by `attempts_allowed` remain locked out even after their retake request is approved; course retakes leave prior progress intact at 100%. | `RetakeRequestController::resetProgress()` (L234-260) |
| `LIM-08` | **High** | **Legacy `AssignmentController::complete()` Bypasses Governance:** `POST` completion endpoint allows any non-admin with `assign modules` to mark **any** learner's `AssignedModule` as `'completed'` without checking `ModuleAccess::canManage($user, $module)`, recalculating progress, creating a `ModuleCompletionApproval`, or issuing a certificate. | Enables cross-course tampering and creates "completed" assignments with 0% `ModuleProgress` and missing credentials. | `AssignmentController::complete()` (L356-368) |
| `LIM-09` | **High** | **Quiz & Question Bank Lack Per-Course Scoping + Manual Grading Disconnected:** `QuizController` (`edit`/`update`/`destroy`) and `QuestionController` (`store`/`destroy`/`gradeAnswer`) verify only `manage quizzes` (or instructor role), never verifying `ModuleAccess::canManage` on the owning course. Furthermore, `QuestionController::gradeAnswer()` updates `user_answers.points_awarded` without updating `QuizAttempt.score`, `status`, or calling `ProgressService::recalculate()`. | Co-instructors can edit/delete other instructors' quizzes; grading short-answer questions has zero effect on pass/fail status or course progress. | `QuizController.php`, `QuestionController.php` (L12-95) |
| `LIM-10` | **Medium** | **CSV User Import Passwordless & Silent Error Handling:** `UserController::import()` creates new users with `password = null` and relies on `Password::sendResetLink()` inside a swallowed `try/catch`; invalid role names in the CSV also fail silently inside a `try/catch`, leaving users created with zero roles. | If SMTP is unconfigured, imported non-SSO users cannot sign in without manual admin password edits; typos in CSV role columns create unprivileged accounts silently. | `UserController::import()` (L159-202) |
| `LIM-11` | **Medium** | **Peer Review Grading Deadlock Risk:** In `AssignmentWorkController::grade()`, instructors cannot record pass/fail if any assigned `PeerReview` row is still `pending` or `submitted` (not yet `approved`/`rejected`). There is no UI/backend timeout or reassignment path if a randomly picked peer reviewer becomes inactive or ignores the assignment. | A single unresponsive peer reviewer can indefinitely block another learner from passing coursework and graduating. | `AssignmentWorkController::submit()` & `grade()` (L88-100, L151-156) |
| `LIM-12` | **Medium** | **Knowledge Base Downloads Lack Department/Enrolment Scoping:** `KnowledgeFileController::download()` and `index()` allow any authenticated user (including self-registered users) to search and download any uploaded Knowledge File regardless of `department_id` or course enrolment. | Internal SOPs or departmental attachments uploaded to Knowledge Files are accessible enterprise-wide to all signed-in accounts. | `KnowledgeFileController::index()/download()` (L15-53, L143-152) |
| `LIM-13` | **Low** | **No Self-Deletion Guard on Admin User Delete:** `UserController::destroy()` deletes `$user` without checking whether `$user->id === auth()->id()` or protecting the last `admin` account. | An administrator could accidentally delete their own account or the sole remaining admin account. | `UserController::destroy()` (L352-359) |
| `LIM-14` | **Low** | **Non-Admin Certificate Filters Ignored in Registry:** In `CertificateController::adminIndex()`, `module_id`, `department_id`, `date_from`, and `date_to` query filters are only applied inside `if ($isAdmin)`; instructors only get text `search` filtering. | Instructors managing large cohorts cannot filter issued certificates by course or date window. | `CertificateController::adminIndex()` (L80-85) |
| `LIM-15` | **Medium** | **Revoked Certificates Vanish Without Revocation Trail on `/verify/{number}`:** `CertificateController::destroy()` performs a hard `$certificate->delete()` rather than setting a revoked status/timestamp. Public verification returns `'not_found'` for revoked credentials identically to fabricated numbers. | External auditors checking a previously printed revoked certificate see "Not Found" rather than an explicit "Revoked on Date" compliance notice. | `CertificateController::destroy()`, `CertificateVerificationController::show()` |
| `LIM-16` | **Medium** | **Reports Top-25 Learner Time Cap & Client Heartbeat Dependency:** `ReportController::index()` limits `learnerTimeRows` (and the exported `learners` CSV) to `.limit(25)` sorted by `total_seconds` descending, and active time relies on browser tab JS heartbeats (`<= 300s` per ping). | Larger organisations exporting the Learners CSV only receive the top 25 learners; tab left idle still accumulates up to browser JS timer limits unless gated by inactivity detection. | `ReportController::index()` (L276), `LearningTimeController::store()` |
| `LIM-17` | **Low** | **Custom Roles Excluded from Automated Reminders & Learner Dashboards:** `WorkflowReminderService`, `QuizController`, `ModuleCompletionApprovalController`, and `LearningTimeController` hardcode `hasRole('learner')` / `role('learner')` rather than checking a learner capability/permission. | Custom roles created via `/roles` (e.g., `contractor_learner`) will not receive due-date reminders, certificate renewals, or quiz access. | `WorkflowReminderService.php`, `QuizController.php`, `RoleController.php` |
| `LIM-18` | **Low** | **Course Hard Deletion Without Active-Enrolment/Certificate Protection:** `TrainingModuleController::destroy()` deletes all stored media (`MediaService::deleteAll`) and calls `$module->delete()` without blocking deletion when active `AssignedModule` or historical `Certificate` records exist. | Deleting a legacy course can cascade-remove `Certificate` or history records needed for long-term compliance audits. | `TrainingModuleController::destroy()` (L352-364) |
| `LIM-19` | **Low** | **Non-Admin `/modules` Available Tab Shows Drafts:** In `TrainingModuleController::index()`, non-admin instructors see `availableModules` (`created_by != user->id`) without filtering out `draft` courses created by other instructors. | Peer instructors see unfinished draft courses of colleagues in the secondary index tab. | `TrainingModuleController::index()` (L46-55) |
| `LIM-20` | **Low** | **SSO & Branding Operational Dependencies Outside App UI:** Institutional SSO (`microsoft`/`google`) requires Composer `laravel/socialite` + environment credentials (showing an error banner on `/login` if absent), and printed certificate logos require an intact `public/storage` symlink. | Missing symlink or `.env` configuration causes broken logo rendering in PDFs or disabled SSO buttons until DevOps intervention. | `SsoController::isConfigured()`, `CertificateService::logoDataUri()` |

---

## 14. Traceability Matrix

| Capability Area | SRS Requirement IDs | Business Rules | Core Implementation Modules | UAT Test Case IDs (`docs/UAT-Test-Script-EEC-LMS.md`) |
| --- | --- | --- | --- | --- |
| **Authentication & SSO** | `FR-AUTH-01` .. `FR-AUTH-06`, `LIM-01`, `LIM-20` | `BR-05` | `AuthenticatedSessionController`, `SsoController`, `RegisteredUserController` | `UAT-AUTH-01` .. `UAT-AUTH-06` |
| **Users, Roles & Org Structure** | `FR-USER-01` .. `FR-USER-07`, `LIM-10`, `LIM-13`, `LIM-17` | `BR-05`, `BR-28`, `BR-30` | `UserController`, `DepartmentController`, `RoleController`, `ProfileController` | `UAT-USER-01` .. `UAT-USER-06` |
| **Course Authoring & Prerequisites** | `FR-CRS-01` .. `FR-CRS-08`, `LIM-18`, `LIM-19` | `BR-07`, `BR-09`, `BR-30` | `TrainingModuleController`, `ModuleTemplateController`, `PrerequisiteService`, `CategoryController`, `MediaService` | `UAT-CRS-01` .. `UAT-CRS-07` |
| **Lessons & Sequential Learning** | `FR-LSN-01` .. `FR-LSN-06`, `FR-LRN-01` .. `FR-LRN-04` | `BR-02`, `BR-04`, `BR-12`, `BR-29`, `BR-35` | `LessonController`, `LearningTimeController`, `LearningTimeLog` | `UAT-LRN-01` .. `UAT-LRN-06` |
| **Quizzes & Retakes** | `FR-QZ-01` .. `FR-QZ-07`, `FR-APL-06`, `LIM-04`, `LIM-06`, `LIM-07`, `LIM-09` | `BR-03`, `BR-06`, `BR-13`, `BR-14`, `BR-15` | `QuizController`, `QuestionController`, `QuizAttemptService`, `RetakeRequestController` | `UAT-QZ-01` .. `UAT-QZ-07` |
| **Discover, Assign & Approvals** | `FR-ENR-01` .. `FR-ENR-06`, `FR-APL-01` .. `FR-APL-05`, `FR-PRG-01` .. `FR-PRG-04`, `LIM-03`, `LIM-05`, `LIM-08` | `BR-01`, `BR-08`, `BR-10`, `BR-11`, `BR-15`, `BR-16`, `BR-17` | `DiscoverController`, `AssignmentController`, `EnrollmentApprovalController`, `LessonCompletionController`, `ModuleCompletionApprovalController`, `ProgressService` | `UAT-ENR-01` .. `UAT-ENR-05`, `UAT-APL-01` .. `UAT-APL-05` |
| **Applied Coursework & Peer Review** | `FR-CW-01` .. `FR-CW-07`, `LIM-11` | `BR-17`, `BR-18`, `BR-19` | `AssignmentWorkController`, `CourseAssignment`, `AssignmentSubmission`, `PeerReview` | `UAT-CW-01` .. `UAT-CW-05` |
| **Certificates & Public Verification** | `FR-CERT-01` .. `FR-CERT-07`, `LIM-14`, `LIM-15`, `LIM-20` | `BR-20`, `BR-21`, `BR-22`, `BR-23` | `CertificateController`, `CertificateVerificationController`, `CertificateService`, `BrandingController` | `UAT-CERT-01` .. `UAT-CERT-05` |
| **Renewals & Automated Notifications** | `FR-REN-01` .. `FR-REN-04`, `FR-NTF-01` .. `FR-NTF-05`, `LIM-17` | `BR-24`, `BR-25`, `BR-26`, `BR-27` | `WorkflowReminderService`, `NotificationService`, `NotificationController`, console commands | `UAT-REN-01` .. `UAT-REN-03` |
| **Dashboards, Reports & Governance** | `FR-RPT-01` .. `FR-RPT-05`, `FR-GOV-01` .. `FR-GOV-04`, `LIM-02`, `LIM-12`, `LIM-16` | `BR-31`, `BR-32`, `BR-33`, `BR-34` | `DashboardController`, `ReportController`, `DashboardAnalyticsService`, `InstructorInsightsService`, `ActivityLogController`, `LogActivity`, `KnowledgeFileController` | `UAT-RPT-01` .. `UAT-RPT-04`, `UAT-SEC-01` .. `UAT-SEC-04` |

