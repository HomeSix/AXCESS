# AXCESS — Reverse-Engineered Requirements & Constraints

> Purpose: this document describes **what the current AXCESS codebase actually does**, so the
> project can be rebuilt deliberately instead of copied. It is derived from the source code
> (migrations, models, controllers, services, routes, seeders, tests, views), not from intent.
>
> Read this as a specification. Where the current code is buggy, contradictory, or incomplete,
> it is flagged in **§16 Known gaps**. Do not rebuild the bugs.
>
> Last generated: 2026-12-09 · Source of truth: this repository.

---

## 0. How to use this document

- **§1–§5** = context: what the product is, who uses it, what stack/constraints apply.
- **§6–§7** = the actual requirements and business rules. These are the parts to implement.
- **§8–§10** = data model, route contract, validation rules. Copy these when building.
- **§11–§12** = state machines and the coverage algorithm (the heart of the app).
- **§13–§15** = non-functional constraints, seed data, test contract.
- **§16** = known bugs/dead code/inconsistencies. **Read this before rebuilding.**
- **§17** = suggested rebuild order.

Requirement IDs (`FR-*`, `BR-*`, `NFR-*`) are stable; reference them in commits/tests.

---

## 1. Product summary

**AXCESS** is a clinic **staff scheduling system** for a small multi-branch clinic group.

A manager builds weekly/monthly schedules of staff shifts across branches, assigns breaks and
standby duties, approves leave, and checks that **minimum clinical coverage** is maintained at
every point in the day. Staff see only their own schedule and can request leave. Admins control
organisation-wide settings and branches.

Core value: **coverage validation** — the system answers "at 13:30 on Tuesday, do we have at
least 1 doctor and 2 nurses actually working (not on break) at this branch?"

### In scope (implemented today)

- Authentication (session login/logout, rate limited).
- Roles: `admin`, `manager`, `staff`.
- Organisation: branches, departments, positions.
- Staff directory CRUD with scoping.
- Shift CRUD with breaks, templates, overnight shifts.
- Coverage engine (30-minute slots, normal minimums + break floors).
- Leave request/approve/reject/cancel workflow.
- Dashboard, weekly grid, monthly calendar (FullCalendar JSON feed), reports.
- Editable scheduling rules and per-branch coverage requirements.
- Audit log of sensitive actions.
- Seed data + feature tests.

### Out of scope / not implemented (yet)

- Standby duty CRUD (schema + display only).
- Replacement workflow (schema only, completely dormant).
- Department/position CRUD screens.
- Branch delete.
- Password reset / registration / profile page.
- Notifications, email, queues, exports, drag-and-drop scheduling.
- Any public/JSON API beyond the calendar events feed.

---

## 2. Domain glossary

| Term | Meaning |
|---|---|
| **Branch** | Physical clinic location with opening hours and timezone. |
| **Department** | Sub-unit of a branch (e.g. General Medicine, Emergency, Pediatrics). |
| **Position** | Job role (Doctor, Nurse, Receptionist, Administrator). Has a stable `slug`. |
| **Shift** | One staff member's working block on a branch: `starts_at` → `ends_at`, optional department/template, status. |
| **Break** | A sub-interval inside a shift (`shift_breaks`). Multiple allowed by schema; form creates one. |
| **Template** | Reusable shift pattern for a branch (Morning/Evening/Night). |
| **Coverage** | Slot-by-slot count of staff *working* vs required minimum per position. |
| **Normal minimum** | Required working headcount per position when nobody of that position is on break. |
| **Break floor** | Reduced required working headcount per position while someone of that position is on break. |
| **Slot** | 30-minute coverage evaluation unit. |
| **Standby duty** | On-call assignment for a date (read-only in current UI). |
| **Replacement** | Record linking an absent user, a replacement user and the original shift. Not used. |

---

## 3. Actors, roles & permission matrix

Roles are a single string column on `users.role`: `admin`, `manager`, `staff`. There are **no
Policy classes**; authorization is done inline in controllers + the `role` middleware.

### FR-ROLE-1 — Middleware

`EnsureRole` (alias `role`) aborts 403 unless `auth()->user()->role` is one of the listed roles.

### Permission matrix

| Capability | guest | staff | manager | admin |
|---|---|---|---|---|
| Login / logout | ✅ login | ✅ | ✅ | ✅ |
| Dashboard | ❌ | ✅ (own data) | ✅ (branch) | ✅ (all / fallback branch) |
| View schedule | ❌ | ✅ own shifts only | ✅ own branch | ✅ selected branch |
| Create/edit/delete shift | ❌ | ❌ | ✅ own branch only | ✅ any branch |
| View leave | ❌ | ✅ own | ✅ own branch | ✅ all |
| Submit leave | ❌ | ✅ | ✅ | ✅ (any user can) |
| Cancel leave | ❌ | ✅ own pending | ✅ branch pending | ✅ any pending |
| Approve/reject leave | ❌ | ❌ | ✅ (intended, see §16) | ✅ (intended, see §16) |
| View reports | ❌ | ✅ own | ✅ own branch | ✅ any branch |
| Staff CRUD | ❌ | ❌ | ✅ staff only, own branch, forced role `staff` | ✅ any role/branch |
| Settings / rules / requirements | ❌ | ❌ | ❌ | ✅ |
| Branches create/edit/update | ❌ | ❌ | ❌ | ✅ |
| Calendar events JSON | ❌ | ✅ own | ✅ branch | ✅ branch param |

### Scoping rules (critical)

- **Admin**: `User::managesBranch($id)` always true; sees all branches; may pick a branch.
- **Manager**: bound to `user.branch_id`. In shifts, staff, leave, reports, events they are
  restricted to that branch. `managesBranch($id)` is true only when `branch_id` matches.
- **Staff**: sees only rows where `user_id = self.id`.
- A manager **cannot** manage another manager/admin via the staff directory; target must be
  `role = staff` and same branch (see BR-STAFF-4).

---

## 4. Tech stack & environment constraints

### NFR-STACK

| Area | Constraint |
|---|---|
| Language | PHP **8.2+** (composer platform pinned to 8.2.0) |
| Framework | **Laravel 12** (`laravel/framework ^12.0`), Laravel Tinker |
| Database (dev/prod) | **MySQL / MariaDB** (`pdo_mysql`), DB name `axcess`, collation `utf8mb4_unicode_ci` |
| Database (tests) | **SQLite in-memory** (`pdo_sqlite` required to run tests) |
| Frontend | **Blade** templates, **Tailwind CSS** via CDN, **Alpine.js** via CDN, **FullCalendar 6.1.15** via CDN |
| Build step | None required (CDN assets). `vite`/`tailwind` exist in `package.json` but the app does not need `npm run build` to work. |
| Timezone | `Asia/Kuala_Lumpur` (config `app.timezone`, overridable by `APP_TIMEZONE`) |
| Locale | `en` |
| Auth | Laravel session guard, `users` provider (Eloquent), password broker table exists but no UI |
| Session driver | `database` (`sessions` table) |
| Cache store | `database` (`cache` table) |
| Queue | `database` (`jobs` table) — **no jobs are dispatched** |
| Mail | `log` — no email is sent |
| Broadcasting | `log` — none |
| Filesystem | `local` — no uploads |
| CSRF | Standard Laravel web middleware (verify CSRF token on POST/PUT/PATCH/DELETE) |

### Required PHP extensions

`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip` (and `pdo_sqlite` to run the test suite).

### NFR-SEC

- Passwords hashed with bcrypt (`BCRYPT_ROUNDS=12` in prod, `4` in tests).
- `password` and `remember_token` are hidden from serialization.
- Route group `auth` protects everything except login; `guest` middleware protects login.
- Login throttled at **5 attempts / minute** (`throttle:5,1`).
- Login regenerates session; logout invalidates session + regenerates CSRF token.
- All state-changing requests are POST/PUT/PATCH/DELETE with CSRF.
- Blade escapes output by default (no raw HTML in the reviewed views).
- `email_verified_at` exists but **verification is not enforced**.
- Mass assignment limited via `$fillable` on every model.

### NFR-PERF / SIMPLICITY

- No pagination on schedule/report/dashboard queries; they load full collections.
- Reports load all shifts in the range into PHP memory and aggregate there.
- Coverage walks 30-minute slots in PHP, one query for shifts + eager-loaded relations.
- Staff list paginates 12; leave list paginates 15.
- No caching of coverage results.

---

## 5. Domain model overview

```
Branch 1─* Department 1─* User *─1 Position
  │            │             │
  │            │             └─* Shift *─1 Branch
  │            │                   └─* ShiftBreak
  │            │
  │            ├─* StaffingRequirement *─1 Position   (branch-wide when department_id NULL,
  │            │                                        department-specific when set)
  │            ├─* ShiftTemplate
  │            └─* StandbyDuty
  │
  ├─* SchedulingRule        (branch_id NULL = global default, else per-branch)
  └─* StaffingRequirement

User 1─* LeaveRequest (reviewed_by → User)
User 1─* StandbyDuty
Shift 1─* Replacement (original_shift_id)
StandbyDuty 1─* Replacement
AuditLog ── morphTo auditable
```

---

## 6. Functional requirements

### 6.1 Authentication (FR-AUTH)

- **FR-AUTH-1** `GET /login` renders the login page (guest only). Heading text includes
  "Welcome back".
- **FR-AUTH-2** `POST /login` validates `email` (email format) + `password`, attempts auth with
  optional `remember`. On failure, returns a validation error on `email` with message
  "These credentials do not match our records." On success, regenerate session and redirect to
  the intended URL or `route('dashboard')` (`/`).
- **FR-AUTH-3** `POST /logout` (auth) logs out, invalidates + regenerates session, redirects to
  login.
- **FR-AUTH-4** Unauthenticated access to protected routes redirects to `route('login')`.
- **FR-AUTH-5** Already-authenticated users hitting guest routes redirect to dashboard.
- **FR-AUTH-6** No registration, password reset, email verification, or profile pages exist.

---

### 6.2 Organisation — Branches, Departments, Positions (FR-ORG)

- **FR-ORG-1** Branches have: `name`, unique uppercase `code`, optional `address`/`phone`,
  `timezone`, `opens_at`, `closes_at`, `is_24_hours`, `is_active`.
- **FR-ORG-2** `GET /branches/create` (admin) shows the create form prefilled with defaults:
  timezone `Asia/Kuala_Lumpur`, 08:00–22:00, not 24h, active.
- **FR-ORG-3** `POST /branches` (admin) creates the branch **inside a DB transaction** and
  **provisions** it (BR-ORG-1), records audit `branch.created`, redirects to settings with
  success.
- **FR-ORG-4** `GET /branches/{branch}/edit` (admin) + `PUT /branches/{branch}` update a branch,
  audit `branch.updated`. Code is re-uppercased/trimmed before validation.
- **FR-ORG-5** There is **no branch delete, index, or show**.
- **FR-ORG-6** Departments belong to exactly one branch; unique by `(branch_id, name)`.
  Departments are created only by seeders and branch provisioning — **no CRUD UI**.
- **FR-ORG-7** Positions are global (not branch-scoped): `Doctor`, `Nurse`, `Receptionist`,
  `Administrator`, each with a unique `slug`. Seeded only — **no CRUD UI**.
- **FR-ORG-8** Branch provisioning (on create) creates, if missing:
  - Department `General Medicine` (code `GEN`).
  - `StaffingRequirement` for branch-wide Doctor (`normal_min=1`, `break_min=1`) and
    Nurse (`normal_min=2`, `break_min=1`).
  - Shift templates `Morning` 08:00–18:00, `Evening` 12:00–22:00, `Night` 22:00–08:00
    (crosses midnight), each 60-minute break.

---

### 6.3 Staff directory (FR-STAFF)

- **FR-STAFF-1** `GET /staff` (admin, manager) paginates 12 staff ordered by name, eager-loads
  branch/department/position. Non-admin restricted to own branch. Filters: `search`
  (name/email/employee_no LIKE), `role`, `status`, and `branch` (admin only).
- **FR-STAFF-2** `GET /staff/create` renders form with branches (scoped), departments (scoped),
  positions, allowed roles. Admins may create any role and leave branch unassigned; managers can
  only create `staff` in their own branch.
- **FR-STAFF-3** `POST /staff` validates (see §10), forces manager-created users to
  `role=staff` + manager's branch, checks department-belongs-to-branch, hashes password (model
  cast), creates user, audits `staff.created`.
- **FR-STAFF-4** `GET /staff/{staff}/edit` + `PUT /staff/{staff}`: admins edit anyone; managers
  may edit only `staff` in their own branch. Managers cannot escalate role/branch. Password
  optional on update. Audits `staff.updated`.
- **FR-STAFF-5** `DELETE /staff/{staff}`: cannot delete self; managers only their own staff;
  audits `staff.deleted`, then deletes (cascades shifts via FK).
- **FR-STAFF-6** No `show` route (`resource(...)->except(['show'])`).
- **FR-STAFF-7** User fields: `name`, unique `email`, `password`, `role`, nullable
  `branch_id`/`department_id`/`position_id`, `phone`, unique `employee_no`,
  `employment_type`, `status`, `remember_token`.

---

### 6.4 Shift scheduling (FR-SHIFT)

- **FR-SHIFT-1** `GET /schedule` shows a week (`?week=YYYY-MM-DD`, Monday start, default current
  week) and optional `?view=week|month` and `?branch=` (admin).
  - Admin: can select any branch (default first).
  - Non-admin: forced to own `branch_id`.
  - Staff: shifts/standbys/leaves filtered to self.
  - Manager: filtered to branch.
  - Data passed to view: branches, branchId, weekStart, weekEndDate, shifts (with user.position,
    breaks, template, department), standbys, approved leaves, staff, active templates,
    departments.
- **FR-SHIFT-2** `GET /schedule/events` returns FullCalendar JSON for `[start, end)` (defaults to
  current month), branch-scoped (admin `?branch=`, non-admin own branch; staff self only).
  Each event: `id`, `title` (user name or "Unassigned"), ISO8601 `start`/`end`,
  `backgroundColor` by position slug (`doctor #4F9A8D`, `nurse #4C8A58`, default `#647F9C`),
  `borderColor`, `textColor`, `extendedProps` (`position`, `status`, `overnight`).
- **FR-SHIFT-3** `GET /schedule/create` (admin/manager) renders shift form with branches, branch
  staff (active), departments, active templates, default date from `?date=`.
- **FR-SHIFT-4** `POST /schedule` validates (§10), forces manager branch, resolves datetimes
  (BR-SHIFT-2), validates break placement, department-belongs-to-branch, staff-belongs-to-branch,
  then runs coverage `validateShift` (min/max length + no overlap). Creates shift + one optional
  break, audits `shift.created`, redirects to the week grid for the start date.
- **FR-SHIFT-5** `GET /schedule/{shift}/edit` + `PUT /schedule/{shift}`: branch access enforced;
  same validations (excluding self from overlap check); deletes **all** existing breaks and
  recreates the single submitted break; audits `shift.updated`.
- **FR-SHIFT-6** `DELETE /schedule/{shift}`: branch access enforced; audits `shift.deleted`
  with old values, then hard-deletes.
- **FR-SHIFT-7** Shift `status` may be `draft|scheduled|confirmed|completed|cancelled`
  (default `scheduled`); no transition rules are enforced.
- **FR-SHIFT-8** Shift templates are per-branch, unique by `(branch_id, name)`, have
  `start_time`, `end_time`, `crosses_midnight`, `break_minutes`, `is_active`. They are **not**
  auto-applied on the server; the form uses them to prefill.
- **FR-SHIFT-9** Overnight shifts are supported by storing end as next day (datetime columns).
- **FR-SHIFT-10** Weekly grid is server-rendered; month view is a read-only FullCalendar.
  No drag-and-drop.

---

### 6.5 Coverage engine (FR-COV)

Implemented in `App\Services\CoverageService`.

- **FR-COV-1** `rules(?branchId)` resolves a `SchedulingRule`: branch-specific row, else global
  (`branch_id IS NULL`), else an empty in-memory model.
- **FR-COV-2** `requirements(branchId, departmentId?)` loads `StaffingRequirement` rows for the
  branch that are either branch-wide (`department_id IS NULL`) or match the department. Rows are
  grouped by position and the department-specific one wins (non-null sorts before null). Returns
  one requirement per position.
- **FR-COV-3** `forDate(branchId, date, departmentId?)` builds a slot-by-slot map for one day:
  - Window = `00:00`–`23:59` unless branch has opening hours, then `opens_at`–`closes_at`
    (if close ≤ open, close moves to next day). 24h branches use the full day.
  - Loads shifts overlapping the window (optionally department-filtered), with
    `user.position` + `breaks`.
  - Walks 30-minute slots from window start to end.
  - Per slot: for each shift where `starts_at <= slot < ends_at`, count by position slug
    (`unassigned` if no position). If any break satisfies `break.starts_at <= slot < break.ends_at`,
    count on-break; else count as working.
  - For each requirement: if anyone of that position is on break, use `break_min`, else
    `normal_min`; compare against **working** count. If short, emit a message:
    `"{Position}: {actual} working, {minimum} required[ during break]"`.
  - Slot result: `time`, `on_shift`, `on_break`, `working`, `ok`, `messages`.
- **FR-COV-4** `summary(...)` returns `{slots, violations, ok}` where violations are slots with
  `ok = false`.
- **FR-COV-5** `validateShift(data, ignoreShiftId?)` returns error strings:
  - end must be after start;
  - duration ≥ `min_shift_minutes`;
  - duration ≤ `max_shift_minutes`;
  - no overlapping shift for the same `user_id` (half-open overlap, across all branches).
- **FR-COV-6** Coverage is computed live (no persistence). It is shown on the dashboard and in
  reports, and used to validate new/edited shifts.

---

### 6.6 Leave (FR-LEAVE)

- **FR-LEAVE-1** `GET /leave` lists leave (paginated 15, newest first) with user/reviewer.
  Scope: staff own; manager own branch; admin all. Optional `?status=` filter. Also computes
  pending count for the same scope.
- **FR-LEAVE-2** `POST /leave` validates `leave_type` in
  `annual|sick|emergency|unpaid|other`, `starts_on >= today`, `ends_on >= starts_on`, optional
  reason ≤1000. Rejects if the user already has an overlapping `pending` or `approved` request.
  Creates status `pending`, audits `leave.requested`.
- **FR-LEAVE-3** `PATCH /leave/{leave}/approve` (admin/manager via middleware): intended to
  authorize reviewer (see §16 bug), require pending, set `approved`, `reviewed_by`,
  `reviewed_at`, optional `manager_notes`; count overlapping shifts and append a warning if any
  (but **do not** modify shifts); audit `leave.approved`.
- **FR-LEAVE-4** `PATCH /leave/{leave}/reject`: same guard; set `rejected` + reviewer/time/notes;
  audit `leave.rejected`.
- **FR-LEAVE-5** `PATCH /leave/{leave}/cancel`: admin any; manager branch-scoped (see §16);
  staff only own. Must be pending. Sets `cancelled`; audit `leave.cancelled`.
- **FR-LEAVE-6** `days()` = inclusive day count (`ends_on - starts_on + 1`).
- **FR-LEAVE-7** Approved leave is displayed on the schedule (`starts_on`–`ends_on` overlap),
  but does **not** block creating a shift.

---

### 6.7 Standby duties (FR-STANDBY)

- **FR-STANDBY-1** Schema exists: user, branch, optional department, `duty_date`, optional
  `starts_at`/`ends_at`, `status` (default `scheduled`), notes.
- **FR-STANDBY-2** Read-only usage only:
  - Dashboard counts today's non-`cancelled` standby duties (branch-scoped).
  - Schedule index lists standby duties for the week (branch/self scoped).
- **FR-STANDBY-3** No create/edit/delete routes or UI.

---

### 6.8 Replacements (FR-REPL) — dormant

- **FR-REPL-1** Schema + model only: `original_shift_id`, `absent_user_id`,
  `replacement_user_id`, optional `standby_duty_id`, reason, created_by.
- **FR-REPL-2** No controller, routes, views, seed data, or service uses it.

---

### 6.9 Dashboard (FR-DASH)

- **FR-DASH-1** Branch context = `user.branch_id`, else first branch ID.
- **FR-DASH-2** Today's shifts: overlapping `[startOfDay, endOfDay]`, branch-scoped; staff see
  only own.
- **FR-DASH-3** Pending leave: manager/admin all in scope (admin all branches), staff own;
  latest 5 shown.
- **FR-DASH-4** Stats: active staff count (branch), today's shift count, pending leave count,
  today's standby count (non-cancelled).
- **FR-DASH-5** Managers/admins with a branch get a live `CoverageService::summary` for today;
  staff do not. Dashboard shows "Coverage status".

---

### 6.10 Reports (FR-REP)

- **FR-REP-1** `GET /reports` takes `?branch=&from=&to=`; defaults: admin branch = own or first;
  from = start of this week; to = end of this week.
- **FR-REP-2** Loads shifts overlapping the range, branch-scoped, staff self-scoped, eager-loads
  user.position + breaks.
- **FR-REP-3** Per-staff aggregation: name, position, shift count, scheduled minutes (sum of
  durations), worked minutes (duration − breaks). Sorted by worked minutes desc.
- **FR-REP-4** Coverage summary is always computed for **today** (not the selected range) —
  see §16.
- **FR-REP-5** Approved leave totals for the range, grouped by leave type, with total days.
- **FR-REP-6** No export; no pagination.

---

### 6.11 Settings (FR-SET)

- **FR-SET-1** `GET /settings` (admin) shows: global scheduling rule (or defaults), branches with
  departments + staffing requirements, positions, all shift templates, per-branch rule rows.
- **FR-SET-2** `PUT /settings` updates the global rule or a specific rule (`rule_id`), validating
  ranges (§10), auditing `settings.updated`.
- **FR-SET-3** `PUT /settings/requirements` updates `normal_min`/`break_min` for submitted
  `requirements[id]` rows, auditing `requirement.updated` per changed row.
- **FR-SET-4** The settings UI can create no new requirement/template/department/position rows;
  it only edits existing rules + requirement numbers.

---

### 6.12 Audit log (FR-AUDIT)

- **FR-AUDIT-1** `AuditLog::record(action, model?, old[], new[], reason?)` stores: current user,
  action, morph type/id, old/new JSON, reason, IP.
- **FR-AUDIT-2** Recorded actions: `branch.created`, `branch.updated`, `shift.created`,
  `shift.updated`, `shift.deleted`, `leave.requested`, `leave.approved`, `leave.rejected`,
  `leave.cancelled`, `staff.created`, `staff.updated`, `staff.deleted`, `settings.updated`,
  `requirement.updated`.
- **FR-AUDIT-3** No audit viewer UI. Table + index on `(auditable_type, auditable_id)` only.

---

## 7. Business rules & invariants

Grouped by area. These are the "must be true" statements.

### Organisation

- **BR-ORG-1** Creating a branch must atomically provision: General Medicine department,
  Doctor/Nurse branch-wide requirements, and Morning/Evening/Night templates (`DB::transaction`).
- **BR-ORG-2** Branch `code` is trimmed + uppercased, matches `^[A-Z0-9_-]+$`, max 20, globally
  unique.
- **BR-ORG-3** Branch `timezone` must be a valid PHP timezone; `opens_at`/`closes_at` are `H:i`.
- **BR-ORG-4** A department's name is unique within its branch; deleting a branch cascades its
  departments.
- **BR-ORG-5** A position `slug` is globally unique and is the key used by the coverage engine.

### Staff

- **BR-STAFF-1** Email globally unique; `employee_no` globally unique when present.
- **BR-STAFF-2** Password required on create (min 8), optional on update; always hashed.
- **BR-STAFF-3** Role must be `admin|manager|staff`; employment type
  `full_time|part_time|contract|intern`; status `active|inactive`.
- **BR-STAFF-4** A manager may only create/edit/delete users with `role=staff` in their own
  branch; manager-created users are forced to `role=staff` + manager branch. Admins bypass.
- **BR-STAFF-5** A user cannot delete their own account.
- **BR-STAFF-6** If both branch and department are set, the department must belong to that branch.
- **BR-STAFF-7** Deleting a user cascades their shifts, leave requests, standby duties, and
  replacement links (FK `cascadeOnDelete`). This is destructive by design.

### Shifts

- **BR-SHIFT-1** A shift's staff member must belong to the shift's branch.
- **BR-SHIFT-2** Times: build start/end from `date + HH:MM`. If end ≤ start, treat end as next
  day (overnight). Breaks are built from the same date; a break start before shift start moves to
  next day; a break end ≤ break start moves to next day.
- **BR-SHIFT-3** A break, if present, must satisfy `shift.start <= break.start` and
  `break.end <= shift.end`, and `break.end > break.start`. Message: "The break must sit inside
  the shift."
- **BR-SHIFT-4** Shift duration must be within `[min_shift_minutes, max_shift_minutes]`
  (defaults 240–720 minutes).
- **BR-SHIFT-5** A user cannot have overlapping shifts (any branch):
  `existing.start < new.end AND existing.end > new.start`. On update, ignore the shift itself.
- **BR-SHIFT-6** If `department_id` is provided it must belong to `branch_id`.
- **BR-SHIFT-7** Non-admin actors are forced to their own `branch_id`; managers cannot schedule
  into another branch.
- **BR-SHIFT-8** Only one break is created/edited per shift through the controller, even though
  the schema allows many; update deletes all breaks first.
- **BR-SHIFT-9** Deleting a shift cascades its breaks.

### Coverage

- **BR-COV-1** Coverage is evaluated only within the branch's opening hours unless `is_24_hours`.
- **BR-COV-2** Granularity is fixed at 30 minutes (`CoverageService::SLOT_MINUTES`).
- **BR-COV-3** A shift covers a slot when `starts_at <= slot < ends_at` (half-open). A break
  covers a slot when `break.starts_at <= slot < break.ends_at`.
- **BR-COV-4** "Working" = on shift and not on break. Requirements compare against working staff.
- **BR-COV-5** Per position, if ≥1 person of that position is on break in a slot, the **break
  floor** applies; otherwise the **normal minimum** applies.
- **BR-COV-6** Department-specific staffing requirement overrides the branch-wide requirement for
  the same position.
- **BR-COV-7** Staff without a position are counted as `unassigned` and never satisfy a
  requirement.
- **BR-COV-8** A slot is `ok` only if every requirement is satisfied; otherwise `messages`
  explain each shortfall.

### Leave

- **BR-LEAVE-1** `starts_on` must be today or later; `ends_on >= starts_on`.
- **BR-LEAVE-2** A user may not have two overlapping `pending`/`approved` requests.
- **BR-LEAVE-3** Only `pending` requests may be approved/rejected/cancelled.
- **BR-LEAVE-4** Approval stores reviewer + timestamp + notes; overlapping shifts are counted
  and warned about but not changed.
- **BR-LEAVE-5** Staff can cancel only their own pending request; managers only within their
  branch; admins any (intended — see §16).
- **BR-LEAVE-6** `leave_type ∈ {annual, sick, emergency, unpaid, other}`.

### Reporting

- **BR-REP-1** Scheduled minutes = shift duration; worked minutes = duration − total break
  minutes (floored at 0).
- **BR-REP-2** Leave day totals are inclusive and only count `approved` leave overlapping the
  range.

---

## 8. Data dictionary

All tables are created by 13 domain migrations (`2026_12_02_0000xx_*`) plus Laravel's
cache/jobs/password_reset/sessions tables. Every table has `id` (bigint PK) and `timestamps`
unless noted. FKs are `foreignId()->constrained()`.

### `branches`
| Column | Type | Default / constraints |
|---|---|---|
| name | string | required |
| code | string | unique |
| address | string nullable | |
| phone | string nullable | |
| timezone | string | `Asia/Kuala_Lumpur` |
| opens_at | time | `08:00` |
| closes_at | time | `22:00` |
| is_24_hours | boolean | false |
| is_active | boolean | true |

### `departments`
| Column | Type | Constraints |
|---|---|---|
| branch_id | FK branches | cascade delete |
| name | string | unique `(branch_id, name)` |
| code | string nullable | |
| is_active | boolean | true |

### `positions`
| Column | Type | Constraints |
|---|---|---|
| name | string | unique |
| slug | string | unique |
| is_clinical | boolean | true |

### `users`
| Column | Type | Constraints |
|---|---|---|
| name | string | |
| email | string | unique |
| email_verified_at | timestamp nullable | |
| password | string | hashed |
| role | string | default `staff` |
| branch_id | FK branches nullable | null on delete |
| department_id | FK departments nullable | null on delete |
| position_id | FK positions nullable | null on delete |
| phone | string nullable | |
| employee_no | string nullable | unique |
| employment_type | string | default `full_time` |
| status | string | default `active` |
| rememberToken | | |

### `scheduling_rules`
| Column | Type | Default |
|---|---|---|
| branch_id | FK branches nullable | unique; NULL = global |
| default_shift_minutes | usmallint | 600 |
| break_minutes | usmallint | 60 |
| min_shift_minutes | usmallint | 240 |
| max_shift_minutes | usmallint | 720 |
| normal_min_doctor | utinyint | 1 |
| normal_min_nurse | utinyint | 2 |
| break_min_doctor | utinyint | 1 |
| break_min_nurse | utinyint | 1 |
| max_weekly_minutes | usmallint | 2700 (seeder uses 3000) |
| min_rest_minutes | usmallint | 480 |

> Only `min_shift_minutes` and `max_shift_minutes` are actually enforced. See §16.

### `shift_templates`
| Column | Type | Constraints |
|---|---|---|
| branch_id | FK branches | cascade delete |
| name | string | unique `(branch_id, name)` |
| start_time | time | |
| end_time | time | |
| crosses_midnight | boolean | false |
| break_minutes | usmallint | 60 |
| is_active | boolean | true |

### `shifts`
| Column | Type | Constraints |
|---|---|---|
| user_id | FK users | cascade delete |
| branch_id | FK branches | cascade delete |
| department_id | FK departments nullable | null on delete |
| shift_template_id | FK shift_templates nullable | null on delete |
| starts_at | datetime | |
| ends_at | datetime | |
| status | string | default `scheduled` |
| notes | text nullable | |
| created_by | FK users nullable | null on delete |

Indexes: `(branch_id, starts_at)`, `(user_id, starts_at)`.

### `shift_breaks`
| Column | Type | Constraints |
|---|---|---|
| shift_id | FK shifts | cascade delete |
| starts_at | datetime | |
| ends_at | datetime | |
| type | string | default `rest` |
| notes | string nullable | |

### `leave_requests`
| Column | Type | Constraints |
|---|---|---|
| user_id | FK users | cascade delete |
| leave_type | string | default `annual` |
| starts_on | date | |
| ends_on | date | |
| reason | text nullable | |
| status | string | default `pending` |
| reviewed_by | FK users nullable | null on delete |
| reviewed_at | datetime nullable | |
| manager_notes | text nullable | |

Indexes: `(user_id, starts_on)`, `status`.

### `standby_duties`
| Column | Type | Constraints |
|---|---|---|
| user_id | FK users | cascade delete |
| branch_id | FK branches | cascade delete |
| department_id | FK departments nullable | null on delete |
| duty_date | date | |
| starts_at | datetime nullable | |
| ends_at | datetime nullable | |
| status | string | default `scheduled` |
| notes | text nullable | |

Index: `(branch_id, duty_date)`.

### `replacements`
| Column | Type | Constraints |
|---|---|---|
| original_shift_id | FK shifts | cascade delete |
| absent_user_id | FK users | cascade delete |
| replacement_user_id | FK users | cascade delete |
| standby_duty_id | FK standby_duties nullable | null on delete |
| reason | text nullable | |
| created_by | FK users nullable | null on delete |

### `staffing_requirements`
| Column | Type | Constraints |
|---|---|---|
| branch_id | FK branches | cascade delete |
| department_id | FK departments nullable | cascade delete |
| position_id | FK positions | cascade delete |
| normal_min | utinyint | 1 |
| break_min | utinyint | 0 |

Unique `(branch_id, department_id, position_id)`; see NULL caveat in §16.

### `audit_logs`
| Column | Type | Constraints |
|---|---|---|
| user_id | FK users nullable | null on delete |
| action | string | |
| auditable_type | string nullable | |
| auditable_id | ubigint nullable | |
| old_values | json nullable | |
| new_values | json nullable | |
| reason | text nullable | |
| ip_address | string(45) nullable | |

Index `(auditable_type, auditable_id)`.

---

## 9. Route contract

All routes are in `routes/web.php`, web middleware, session auth.

| Method | URI | Name | Middleware | Controller@action |
|---|---|---|---|---|
| GET | `/login` | login | guest | LoginController@show |
| POST | `/login` | — | guest, throttle:5,1 | LoginController@login |
| POST | `/logout` | logout | auth | LoginController@logout |
| GET | `/` | dashboard | auth | DashboardController@index |
| GET | `/schedule` | schedule.index | auth | ScheduleController@index |
| GET | `/schedule/events` | schedule.events | auth | ScheduleController@events |
| GET | `/schedule/create` | schedule.create | auth, role:admin,manager | ScheduleController@create |
| POST | `/schedule` | schedule.store | auth, role:admin,manager | ScheduleController@store |
| GET | `/schedule/{shift}/edit` | schedule.edit | auth, role:admin,manager | ScheduleController@edit |
| PUT | `/schedule/{shift}` | schedule.update | auth, role:admin,manager | ScheduleController@update |
| DELETE | `/schedule/{shift}` | schedule.destroy | auth, role:admin,manager | ScheduleController@destroy |
| GET | `/leave` | leave.index | auth | LeaveController@index |
| POST | `/leave` | leave.store | auth | LeaveController@store |
| PATCH | `/leave/{leaveRequest}/cancel` | leave.cancel | auth | LeaveController@cancel |
| PATCH | `/leave/{leaveRequest}/approve` | leave.approve | auth, role:admin,manager | LeaveController@approve |
| PATCH | `/leave/{leaveRequest}/reject` | leave.reject | auth, role:admin,manager | LeaveController@reject |
| GET | `/reports` | reports.index | auth | ReportController@index |
| GET | `/staff` | staff.index | auth, role:admin,manager | StaffController@index |
| GET | `/staff/create` | staff.create | auth, role:admin,manager | StaffController@create |
| POST | `/staff` | staff.store | auth, role:admin,manager | StaffController@store |
| GET | `/staff/{staff}/edit` | staff.edit | auth, role:admin,manager | StaffController@edit |
| PUT | `/staff/{staff}` | staff.update | auth, role:admin,manager | StaffController@update |
| DELETE | `/staff/{staff}` | staff.destroy | auth, role:admin,manager | StaffController@destroy |
| GET | `/settings` | settings.index | auth, role:admin | SettingsController@index |
| PUT | `/settings` | settings.update | auth, role:admin | SettingsController@update |
| PUT | `/settings/requirements` | settings.requirements.update | auth, role:admin | SettingsController@updateRequirements |
| GET | `/branches/create` | branches.create | auth, role:admin | BranchController@create |
| POST | `/branches` | branches.store | auth, role:admin | BranchController@store |
| GET | `/branches/{branch}/edit` | branches.edit | auth, role:admin | BranchController@edit |
| PUT | `/branches/{branch}` | branches.update | auth, role:admin | BranchController@update |

Health check: `GET /up` (framework default). `routes/console.php` has no custom commands.

---

## 10. Validation rules reference

### Branch (`BranchController::validated`)

```
name              required string max:255
code              required string max:20 regex:/^[A-Z0-9_-]+$/ unique:branches,code (ignore self)
address           nullable string max:255
phone             nullable string max:30
timezone          required timezone
opens_at          required date_format:H:i
closes_at         required date_format:H:i
is_24_hours       nullable boolean  → boolean()
is_active         nullable boolean  → boolean()
```

### Staff (`StaffController::validationRules`)

```
name              required string max:255
email             required email max:255 unique:users,email (ignore self)
password          create: required string min:8 | update: nullable string min:8
role              required in:admin,manager,staff
branch_id         nullable exists:branches,id
department_id     nullable exists:departments,id
position_id       nullable exists:positions,id
phone             nullable string max:30
employee_no       nullable string max:50 unique:users,employee_no (ignore self)
employment_type   required in:full_time,part_time,contract,intern
status            required in:active,inactive
```

Plus: department must belong to branch (if both set).

### Shift (`ScheduleController::shiftRules`)

```
user_id             required exists:users,id
branch_id           required exists:branches,id
department_id       nullable exists:departments,id
shift_template_id   nullable exists:shift_templates,id
date                required date
start_time          required date_format:H:i
end_time            required date_format:H:i
break_start         nullable date_format:H:i
break_end           nullable date_format:H:i
break_type          nullable in:rest,lunch,prayer,other
status              nullable in:draft,scheduled,confirmed,completed,cancelled
notes               nullable string max:1000
```

Plus: break inside shift, department belongs to branch, staff belongs to branch, coverage
min/max + overlap.

### Leave (`LeaveController::store`)

```
leave_type   required in:annual,sick,emergency,unpaid,other
starts_on    required date after_or_equal:today
ends_on      required date after_or_equal:starts_on
reason       nullable string max:1000
```

Plus: no overlap with own pending/approved leave.

### Settings rule (`SettingsController::update`)

```
rule_id             nullable exists:scheduling_rules,id
default_shift_minutes  required integer 60..1440
break_minutes          required integer 0..240
min_shift_minutes      required integer 60..1440
max_shift_minutes      required integer 60..1440
normal_min_doctor      required integer 0..20
normal_min_nurse       required integer 0..20
break_min_doctor       required integer 0..20
break_min_nurse        required integer 0..20
max_weekly_minutes     required integer 0..10080
min_rest_minutes       required integer 0..1440
```

### Settings requirements

```
requirements                required array
requirements.*.normal_min   required integer 0..20
requirements.*.break_min    required integer 0..20
```

### Login

```
email     required string email
password  required string
```

---

## 11. State machines & enums

### Leave status

```
pending ──approve──> approved
pending ──reject───> rejected
pending ──cancel───> cancelled
```

Only `pending` may transition (`ensurePending`). Terminal states are final. There is no
re-open/undo.

### Shift status

```
draft | scheduled (default) | confirmed | completed | cancelled
```

No transition enforcement. Status is just a validated string used for display/events.

### Enums (free strings in DB, validated at boundaries)

| Field | Values |
|---|---|
| `users.role` | `admin`, `manager`, `staff` |
| `users.employment_type` | `full_time`, `part_time`, `contract`, `intern` |
| `users.status` | `active`, `inactive` |
| `shifts.status` | `draft`, `scheduled`, `confirmed`, `completed`, `cancelled` |
| `shift_breaks.type` | `rest`, `lunch`, `prayer`, `other` |
| `leave_requests.leave_type` | `annual`, `sick`, `emergency`, `unpaid`, `other` |
| `leave_requests.status` | `pending`, `approved`, `rejected`, `cancelled` |
| `standby_duties.status` | free string (seed uses `scheduled`; dashboard excludes `cancelled`) |

---

## 12. Coverage algorithm (precise)

```
SLOT_MINUTES = 30

forDate(branchId, date, departmentId?):
    windowStart = date 00:00
    windowEnd   = date 23:59 (endOfDay)
    branch = Branch.find(branchId)
    if branch and not branch.is_24_hours:
        windowStart = date at branch.opens_at
        windowEnd   = date at branch.closes_at
        if windowEnd <= windowStart: windowEnd += 1 day

    shifts = Shift
        .where(branch_id = branchId)
        .when(departmentId, where department_id = departmentId)
        .where(starts_at < windowEnd)
        .where(ends_at > windowStart)
        .with(user.position, breaks)

    requirements = requirementsFor(branchId, departmentId)  // one per position

    slots = []
    cursor = windowStart
    while cursor < windowEnd:
        onShift = {}, onBreak = {}, working = {}

        for shift in shifts:
            if shift.starts_at > cursor or shift.ends_at <= cursor: continue
            slug = shift.user.position.slug or 'unassigned'
            onShift[slug] += 1
            if any break in shift.breaks where break.starts_at <= cursor < break.ends_at:
                onBreak[slug] += 1
            else:
                working[slug] += 1

        messages = []
        for req in requirements:
            slug = req.position.slug
            onBreakForPosition = onBreak[slug] > 0
            minimum = onBreakForPosition ? req.break_min : req.normal_min
            actual  = working[slug] or 0
            if actual < minimum:
                messages.append(
                  "{position.name}: {actual} working, {minimum} required" +
                  (onBreakForPosition ? " during break" : ""))

        slots.append({ time: cursor, on_shift, on_break, working,
                       ok: messages is empty, messages })
        cursor += 30 minutes

    return slots

summary(...) = { slots, violations: slots where not ok, ok: violations is empty }
```

### `requirementsFor(branchId, departmentId?)`

```
StaffingRequirement
  .where(branch_id = branchId)
  .where(department_id IS NULL OR department_id = departmentId)
  .groupBy(position_id)
  .for each group: pick the row with the largest department_id
                  (non-null wins → department override)
```

### `validateShift(data, ignoreShiftId?)`

```
start, end = parse
rules = SchedulingRule.forBranch(branch_id)

errors = []
if end <= start:
    errors += "The end time must be after the start time."
else:
    minutes = start.diffInMinutes(end)
    if minutes < rules.min_shift_minutes:
        errors += "Shift is shorter than the {min}-minute minimum."
    if minutes > rules.max_shift_minutes:
        errors += "Shift is longer than the {max}-minute maximum."

if exists Shift where user_id = data.user_id
   and (ignoreShiftId → id != ignoreShiftId)
   and starts_at < end and ends_at > start:
       errors += "This staff member already has an overlapping shift."

return errors
```

---

## 13. Non-functional requirements

- **NFR-1 Correctness**: coverage must be deterministic for a given set of shifts, breaks,
  requirements and opening hours.
- **NFR-2 Timezone**: all datetimes are stored/interpreted in the app timezone
  (`Asia/Kuala_Lumpur`). No per-user timezone; branch timezone is stored but **not used** by
  coverage (it uses the app timezone).
- **NFR-3 Authorization**: every mutating route is behind `auth`; management routes behind
  `role:admin,manager`; settings/branches behind `role:admin`. Branch scoping is enforced in
  controllers (`managesBranch`).
- **NFR-4 Data integrity**: FKs with cascade/null behavior; unique constraints on emails,
  employee numbers, branch codes, position slugs, department names per branch, template names
  per branch, one global rule (`branch_id` unique).
- **NFR-5 Transactionality**: only branch creation uses an explicit DB transaction.
- **NFR-6 Auditability**: sensitive mutations write an `audit_logs` row with actor and IP.
- **NFR-7 Portability**: runs on XAMPP MySQL locally; tests run on SQLite in-memory.
- **NFR-8 No build dependency**: works with CDN frontend assets.
- **NFR-9 Testability**: coverage logic isolated in a service, no HTTP dependency.
- **NFR-10 Simplicity**: server-rendered Blade, no SPA, no API versioning.

---

## 14. Seed / demo data contract

`php artisan db:seed` runs, in order:

1. **PositionSeeder** — Doctor, Nurse, Receptionist, Administrator.
2. **BranchSeeder** — `MAIN` (08:00–22:00), `NORTH` (09:00–19:00); departments
   Main: General Medicine, Emergency, Pediatrics; North: General Medicine.
3. **SchedulingRuleSeeder** — one global rule: 600 default, 60 break, 240–720 shift,
   normal 1 doctor / 2 nurses, break 1/1, max weekly **3000**, min rest 480.
4. **StaffingRequirementSeeder** — each branch: Doctor (1 normal / 1 break),
   Nurse (2 normal / 1 break), branch-wide.
5. **ShiftTemplateSeeder** — each branch: Morning 08–18, Evening 12–22, Night 22–08 (overnight).
6. **UserSeeder** — 20 users (2 admin-ish, 2 managers, doctors/nurses/reception), all password
   `password`, emails `@axcess.test`.
7. **DemoDataSeeder** — current week Mon–Fri morning/evening shifts for Main (with staggered
   breaks), Saturday overnight example, North weekday shifts, 2 standby duties, 1 approved +
   1 pending leave. Skips entirely if any shift already exists.

Demo accounts (password `password`):
`admin@axcess.test`, `manager@axcess.test`, `north.manager@axcess.test`,
`doctor1..4@axcess.test`, `nurse1..5@axcess.test`, `reception@axcess.test`,
`north.doctor@axcess.test`, `north.doctor2@axcess.test`, `north.nurse1..4@axcess.test`,
`north.reception@axcess.test`.

---

## 15. Test contract

17 feature tests + 1 unit test, all `RefreshDatabase` and seeded.

### AuthTest (7)
1. Guest redirected to `/login`.
2. Login page loads and shows "Welcome back".
3. Manager logs in → redirect `/`, authenticated, dashboard shows "Coverage status".
4. Invalid credentials → error on `email`, still guest.
5. Staff forbidden from `/staff`, `/settings`, `/schedule/create`.
6. Staff can view own schedule ("My schedule").
7. Manager sees team schedule ("Schedule", not "My schedule").

### CoverageTest (4)
1. Full morning+evening coverage → `summary.ok === true`.
2. A single nurse taking a break violates the break floor during 12:00–13:00.
3. Overlapping shift rejected (error contains "overlapping").
4. Shift shorter than minimum rejected (error contains "shorter").

### LeaveTest (6)
1. Staff submits leave → pending row saved.
2. Overlapping leave → error on `starts_on`.
3. Manager approves pending leave → status approved, reviewer set.
4. Staff cannot approve → 403.
5. Staff cancels own pending → cancelled.
6. Staff cannot cancel another's leave → 403.

### Unit
- Trivial `assertTrue(true)`.

> Note: tests require `pdo_sqlite`. They currently fail in this environment with
> "could not find driver", which is an environment issue, not necessarily an app failure.

---

## 16. Known gaps, dead code & inconsistencies (READ BEFORE REBUILDING)

These are problems in the current codebase. Rebuild the **intent**, not the defect.

### Critical

1. **Undefined `LeaveController::authorizeReview()`** — `approve()`, `reject()` and the
   manager/admin branch of `cancel()` call `$this->authorizeReview(...)`, but the method is
   **not defined anywhere**. These actions will throw a fatal error at runtime. The tests that
   approve leave cannot pass in a working environment.  
   → Intended behavior: admins may review any; managers may review only requests from users in
   their branch; likely managers should not review their own request.

### Configuration / duplicate sources of truth

2. **Unused `SchedulingRule` fields** — only `min_shift_minutes` and `max_shift_minutes` are
   enforced. `default_shift_minutes`, `break_minutes`, `normal_min_*`, `break_min_*`,
   `max_weekly_minutes`, `min_rest_minutes` are stored/editable but **never read**.
3. **Two coverage config systems** — `scheduling_rules.normal_min_doctor/nurse` /
   `break_min_*` duplicate `staffing_requirements`, but the coverage engine reads **only**
   `staffing_requirements`. Editing the rule numbers in Settings has no effect on coverage.
4. **Seeder mismatch** — `max_weekly_minutes` is `2700` in the migration default but `3000` in
   `SchedulingRuleSeeder`, and the README says 2700.
5. **`forBranch()` fallback** — if no global rule row exists, it returns `new static()` with
   null numeric attributes; comparisons against null are unreliable. Ensure a global rule always
   exists (or define in-memory defaults).

### Authorization

6. **No Policy classes** despite the README claiming policies; all checks are inline.
7. **`authorizeReview` missing** (see #1) means approve/reject/cancel authorization is
   effectively broken.
8. **Report branch list leak** — `ReportController` passes `Branch::all()` to every user
   (including staff), even though queries are scoped.
9. **Schedule leaves for admin not branch-filtered** — shifts and standbys are branch-scoped,
   but approved leaves are not when an admin selects a branch, so leaves from other branches can
   appear on the week grid.

### Feature gaps

10. **Replacements dormant** — table/model only, no workflow.
11. **Standby read-only** — no CRUD despite being a stated feature.
12. **No department/position CRUD**.
13. **No branch delete**.
14. **No password reset / profile / registration** (reset table exists).
15. **No drag-and-drop** scheduling; month calendar is read-only.
16. **No exports**, notifications, emails, or queued jobs.
17. **Coverage in reports is always for "today"**, not the report's `from`–`to` range.

### Data-model caveats

18. **`staffing_requirements` unique with nullable `department_id`** — in MySQL, NULLs are
    distinct in unique indexes, so multiple branch-wide rows for the same position can exist
    despite the unique constraint. App `firstOrCreate` mitigates normal flow, but it is not a
    real invariant. Consider a generated column or separate partial-unique strategy.
19. **`unassigned` staff are invisible to coverage checks** — users with no position never
    satisfy any requirement and don't trigger a violation by themselves.
20. **Deleting a user hard-deletes their shifts/leave/standby** (cascade) — no soft deletes.
21. **No check that approved leave blocks shift creation** — only a warning on approval; a shift
    can still be created on approved leave.
22. **Break is single in the UI but plural in the schema** — update deletes all breaks and
    recreates one; any extra breaks created outside the UI would be lost on edit.
23. **`SchedulingRule` is a single global row + optional per-branch rows**, but the Settings UI
    edits only the global rule unless `rule_id` targets a branch row; branch rows are never
    created anywhere.

### Environment / operations

24. **Tests fail without `pdo_sqlite`** (this environment currently lacks it).
25. **Coverage uses the app timezone, not `branch.timezone`** — branches have a timezone column
    that is unused.
26. **No concurrency control** on shift overlap checks — two simultaneous requests could both
    pass the overlap check and create conflicts (no unique constraint or lock).
27. **Coverage loop can produce a final partial slot** if the window length is not a multiple of
    30 minutes; harmless but note it.

---

## 17. Suggested rebuild order

Build in vertical slices, each with tests. This order minimizes rework.

1. **Project skeleton & env** — Laravel 12, MySQL + SQLite test config, timezone, auth scaffolding
   (custom login only).
2. **Schema** — all 13 domain migrations exactly as §8; add seeders for positions/branches.
3. **Auth + roles + middleware** — `EnsureRole`, scoping helpers on `User`
   (`isAdmin`, `isManager`, `canManage`, `managesBranch`).
4. **Organisation** — branch CRUD + `BranchProvisioner` (transaction) + audit stub.
5. **Staff directory** — CRUD + scoping + validation + audit.
6. **Shift scheduling** — form, time resolution (overnight/breaks), validation helpers.
7. **Coverage service** — implement exactly §12 **before** wiring it into UI; write the 4
   coverage tests first/alongside.
8. **Shift validation integration** — min/max + overlap + coverage errors.
9. **Leave workflow** — request/overlap, approve/reject/cancel **with a real
   `authorizeReview()`**.
10. **Dashboard** — stats, today's shifts, pending leave, coverage.
11. **Reports** — per-staff hours, leave totals, and **coverage for the selected range**
    (fix gap #17).
12. **Settings** — decide on **one** coverage config source (recommend `staffing_requirements`
    only) and remove duplicate/unused rule fields (fix gaps #2–4).
13. **Audit log** — wire `record()` into all mutations; optionally add a viewer.
14. **Standby CRUD** then **replacements** (optional, if the product needs them).
15. **Tests** — re-create the 17 feature tests + coverage tests; verify with `php artisan test`.

### Decisions to make consciously

- Keep both `scheduling_rules` minimum fields and `staffing_requirements`, or consolidate?
  (Recommend: keep `staffing_requirements` for coverage; keep only shift-length/rest rules in
  `scheduling_rules`.)
- Should approved leave block shift creation? (Current: no. A real clinic should say yes.)
- Should managers review their own leave? (Current intent ambiguous.)
- Do you need standby/replacements at all for the course scope?
- Should branch timezone be honored per branch, or keep a single app timezone?

---

## 18. Traceability map (where each requirement lives today)

| Area | Files |
|---|---|
| Auth | `app/Http/Controllers/Auth/LoginController.php`, `routes/web.php` |
| Roles | `app/Http/Middleware/EnsureRole.php`, `app/Models/User.php`, `bootstrap/app.php` |
| Branches | `BranchController.php`, `BranchProvisioner.php`, `branches/*` views |
| Staff | `StaffController.php`, `staff/*` views, `User.php` |
| Shifts | `ScheduleController.php`, `Shift.php`, `ShiftBreak.php`, `ShiftTemplate.php`, `schedule/*` views |
| Coverage | `app/Services/CoverageService.php`, `SchedulingRule.php`, `StaffingRequirement.php` |
| Leave | `LeaveController.php`, `LeaveRequest.php`, `leave/index.blade.php` |
| Standby | `StandbyDuty.php`, `DashboardController.php`, `ScheduleController.php` |
| Replacements | `Replacement.php` (dormant) |
| Dashboard | `DashboardController.php`, `dashboard.blade.php` |
| Reports | `ReportController.php`, `reports/index.blade.php` |
| Settings | `SettingsController.php`, `settings/index.blade.php` |
| Audit | `AuditLog.php`, `audit_logs` migration |
| Seed | `database/seeders/*` |
| Tests | `tests/Feature/{Auth,Coverage,Leave}Test.php` |
