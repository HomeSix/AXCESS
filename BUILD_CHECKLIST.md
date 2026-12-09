# AXCESS — Build Checklist

> Companion to **[`REQUIREMENTS.md`](./REQUIREMENTS.md)**. That file is the *what*; this file is
> the *order of work* and the *proof that each step is done*.
>
> Rules of engagement:
> - Work top-to-bottom. Do not start a phase until the previous phase's **Exit criteria** pass.
> - Every task references its requirement IDs (`FR-*`, `BR-*`, `NFR-*`) from `REQUIREMENTS.md`.
> - Every phase ends with **green tests + a working app**, not "code written".
> - Tag/commit at each milestone: `git tag m0-foundation`, `m1-schema`, … so you can always return.
> - When a task says "decide", make the decision **in writing** before coding it.

---

## Progress tracker

| Phase | Milestone | Status |
|---|---|---|
| 0 | Foundation & environment | ✅ |
| 1 | Schema + models + seed foundation | ✅ |
| 2 | Auth, roles, scoping | ⬜ |
| 3 | Organisation (branches, provisioning) | ⬜ |
| 4 | Staff directory | ⬜ |
| 5 | Shift scheduling | ⬜ |
| 6 | Coverage engine (core) | ⬜ |
| 7 | Shift validation integration | ⬜ |
| 8 | Leave workflow | ⬜ |
| 9 | Dashboard | ⬜ |
| 10 | Reports | ⬜ |
| 11 | Settings (single source of truth) | ⬜ |
| 12 | Audit log wiring | ⬜ |
| 13 | Standby CRUD (optional) | ⬜ |
| 14 | Replacements (optional) | ⬜ |
| 15 | Hardening & release | ⬜ |

Legend: ⬜ not started · 🟡 in progress · ✅ done · ⏸ blocked

---

## Phase 0 — Foundation & environment

**Goal:** a Laravel 12 app that boots, connects to MySQL, and runs an empty test suite.

- [x] **P0-T1** Create a fresh Laravel 12 project (PHP 8.2+). Keep the existing repo only as
  reference; build in a clean directory or branch. — `NFR-STACK`
- [x] **P0-T2** Install PHP extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`,
  **`pdo_sqlite`** (needed for tests). — `NFR-STACK`
- [x] **P0-T3** Create MySQL database `axcess` (`utf8mb4_unicode_ci`) and configure `.env`
  (`APP_NAME=AXCESS`, `APP_TIMEZONE=Asia/Kuala_Lumpur`, `DB_*`).
- [x] **P0-T4** Set `config/app.php` timezone default to `Asia/Kuala_Lumpur`. — `NFR-2`
- [x] **P0-T5** Configure `phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`,
  `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `BCRYPT_ROUNDS=4`.
- [x] **P0-T6** Set drivers as in requirements: session `database`, cache `database`,
  queue `database` (no jobs), mail `log`. — `NFR-STACK`
- [x] **P0-T7** Remove the default `welcome` view / example tests; add `GET /up` health check.
- [x] **P0-T8** Create the base Blade layouts: guest + authenticated app shell with nav slots.
  No feature logic yet.

**Exit criteria**
- `php artisan about` runs; `php artisan migrate` runs.
- `php artisan test` executes (0 tests, exit 0).
- App serves `/up` with 200.

---

## Phase 1 — Schema, models & seed foundation

**Goal:** the entire data model exists and can be seeded reproducibly.

### Migrations (in dependency order) — `BR-ORG-*`, §8
- [x] **P1-T1** `branches`
- [x] **P1-T2** `departments` (FK branch, unique `branch_id+name`)
- [x] **P1-T3** `positions` (unique `name`, `slug`)
- [x] **P1-T4** `users` (+ `password_reset_tokens`, `sessions`)
- [x] **P1-T5** `scheduling_rules` (unique `branch_id`; NULL = global)
- [x] **P1-T6** `shift_templates` (unique `branch_id+name`)
- [x] **P1-T7** `shifts` (indexes `branch_id+starts_at`, `user_id+starts_at`)
- [x] **P1-T8** `shift_breaks` (FK shift cascade)
- [x] **P1-T9** `leave_requests` (indexes `user_id+starts_on`, `status`)
- [x] **P1-T10** `standby_duties` (index `branch_id+duty_date`)
- [x] **P1-T11** `replacements` (dormant but create the table)
- [x] **P1-T12** `staffing_requirements` (unique `branch_id+department_id+position_id`)
- [x] **P1-T13** `audit_logs` (index `auditable_type+auditable_id`)

### Models — §5, §8
- [x] **P1-T14** Every model: `$fillable`, `casts()` (dates/datetimes/booleans/integers), relations.
- [x] **P1-T15** `User` helpers: `isAdmin()`, `isManager()`, `canManage()`, `managesBranch()`,
  `initials()`, `scopeActive()`. — `FR-ROLE-1`
- [x] **P1-T16** `Shift` helpers: `scopeBetween()`, `durationMinutes()`, `breakMinutes()`,
  `workedMinutes()`, `isOvernight()`. — `BR-REP-1`
- [x] **P1-T17** `LeaveRequest`: `scopePending()`, `isPending()`, `days()`.
- [x] **P1-T18** `SchedulingRule::forBranch()` with **safe in-memory defaults** (fix gap #5).
- [x] **P1-T19** `ShiftBreak::durationMinutes()`.

### Seeders — §14
- [x] **P1-T20** `PositionSeeder` (Doctor/Nurse/Receptionist/Administrator).
- [x] **P1-T21** `BranchSeeder` (MAIN 08–22, NORTH 09–19; departments).
- [x] **P1-T22** `SchedulingRuleSeeder` (one global row; pick final weekly/rest values — see
  Decision D1).
- [x] **P1-T23** `StaffingRequirementSeeder` (Doctor 1/1, Nurse 2/1 per branch).
- [x] **P1-T24** `ShiftTemplateSeeder` (Morning/Evening/Night per branch).
- [x] **P1-T25** `UserSeeder` (20 demo users, password `password`).
- [x] **P1-T26** `DemoDataSeeder` (current-week shifts, overnight example, standby, leave).
- [x] **P1-T27** `DatabaseSeeder` calls everything in order; `DemoDataSeeder` is idempotent
  (skip if shifts exist).

**Exit criteria**
- `php artisan migrate:fresh --seed` completes with no errors.
- Expected row counts: 4 positions, 2 branches, 4 departments, 20 users, 1 global rule,
  4 staffing requirements, 6 templates.
- In Tinker: `User::first()->branch->name`, `Shift::first()->breaks`, `Branch::first()->departments`
  all resolve.

---

## Phase 2 — Auth, roles & scoping

**Goal:** login/logout works; roles gate routes; scoping helpers behave.

- [ ] **P2-T1** `LoginController@show/login/logout` exactly per `FR-AUTH-1..4`.
- [ ] **P2-T2** `EnsureRole` middleware + alias `role` in `bootstrap/app.php`. — `FR-ROLE-1`
- [ ] **P2-T3** Guest/auth redirect behavior (`redirectGuestsTo`, `redirectUsersTo`). — `FR-AUTH-4/5`
- [ ] **P2-T4** Routes: `/login` (guest, `throttle:5,1`), `/logout` (auth), `/` (auth).
- [ ] **P2-T5** Login page shows "Welcome back"; validation message text exactly per spec.
- [ ] **P2-T6** Scaffold nav shell with role-aware links (placeholders OK).

**Tests to write** — `AuthTest` cases 1–4 (`FR-AUTH`, §15)
- [ ] guest redirected to `/login`
- [ ] login page loads
- [ ] manager logs in → `/` + authenticated
- [ ] invalid credentials → error on `email`, still guest

**Exit criteria**
- 4 auth tests green.
- Manual: login as manager and staff; logout works; `/login` blocked while authenticated.

---

## Phase 3 — Organisation: branches + provisioning

**Goal:** admins can create/edit branches; new branches are usable immediately.

- [ ] **P3-T1** `BranchController@create` with defaults (`FR-ORG-2`).
- [ ] **P3-T2** `BranchController@store` in a DB transaction + call `BranchProvisioner`
  (`FR-ORG-3`, `BR-ORG-1`).
- [ ] **P3-T3** `BranchController@edit/update`; uppercase/trim `code` before validation
  (`FR-ORG-4`, `BR-ORG-2`).
- [ ] **P3-T4** Validation exactly as §10 (timezone, `H:i`, regex, unique ignore self).
- [ ] **P3-T5** `BranchProvisioner`: General Medicine dept, Doctor/Nurse requirements,
  Morning/Evening/Night templates — all `firstOrCreate`. — `FR-ORG-8`
- [ ] **P3-T6** Audit `branch.created` / `branch.updated` (stub `AuditLog::record` if Phase 12
  not done; wire fully later). — `FR-AUDIT-2`
- [ ] **P3-T7** Branch create/edit Blade forms + admin-only routes.

**Tests**
- [ ] Creating a branch provisions 1 dept + 2 requirements + 3 templates.
- [ ] Duplicate code rejected; lowercase normalized to uppercase.
- [ ] Non-admin gets 403 on `/branches/create`.
- [ ] Audit rows exist for create/update.

**Exit criteria**
- `FR-ORG-1..8`, `BR-ORG-1..5` satisfied for branches.
- Manual: admin creates a third branch and it appears with templates + requirements.

---

## Phase 4 — Staff directory

**Goal:** admin/manager can manage staff with correct scoping and escalation rules.

- [ ] **P4-T1** `StaffController@index`: paginate 12, search name/email/employee_no, filters
  role/status/branch(admin), branch-scoped for non-admin. — `FR-STAFF-1`
- [ ] **P4-T2** `create/store`: validation §10; manager forced `role=staff` + own branch. — `FR-STAFF-3`
- [ ] **P4-T3** `edit/update`: admin any; manager only own `staff`; password optional. — `FR-STAFF-4`
- [ ] **P4-T4** `destroy`: block self-delete; manager scope; cascade documented. — `FR-STAFF-5`
- [ ] **P4-T5** Department-belongs-to-branch check. — `BR-STAFF-6`
- [ ] **P4-T6** Password hashing via model cast; hide password/remember_token. — `NFR-SEC`
- [ ] **P4-T7** Audit `staff.created/updated/deleted`. — `FR-AUDIT-2`
- [ ] **P4-T8** Blade index/create/edit/shared form with role/branch/department/position fields.

**Tests**
- [ ] Manager can create staff only in own branch, forced `role=staff`.
- [ ] Manager cannot edit/delete a manager or cross-branch staff (403).
- [ ] Duplicate email/employee_no rejected.
- [ ] Self-delete blocked.
- [ ] Department from another branch rejected.

**Exit criteria**
- `FR-STAFF-1..7`, `BR-STAFF-1..7` satisfied.
- Manual: create a staff member as manager; verify they can log in.

---

## Phase 5 — Shift scheduling

**Goal:** create/edit/delete shifts with breaks, overnight handling, scoping, and a JSON feed.

- [ ] **P5-T1** `ScheduleController@index`: week param (Monday start), `view`, `branch` (admin),
  scoping for staff/manager/admin. — `FR-SHIFT-1`
- [ ] **P5-T2** Build a **time-resolution helper** (unit-test it):
  end ≤ start → next day; break shifts handled. — `BR-SHIFT-2`
- [ ] **P5-T3** `store`: validation §10, force manager branch, break-inside-shift,
  department-belongs-branch, staff-belongs-branch. — `FR-SHIFT-4`, `BR-SHIFT-1/3/6/7`
- [ ] **P5-T4** Create shift + one optional break; audit `shift.created`.
- [ ] **P5-T5** `edit/update`: branch access; **delete all breaks then recreate one** (or improve
  to diff — decide, see gap #22); audit `shift.updated`. — `FR-SHIFT-5`
- [ ] **P5-T6** `destroy`: branch access; audit old values; hard delete. — `FR-SHIFT-6`
- [ ] **P5-T7** `events` JSON with color mapping and `extendedProps`. — `FR-SHIFT-2`
- [ ] **P5-T8** Week grid + month FullCalendar views; form with template prefill. — `FR-SHIFT-10`
- [ ] **P5-T9** Branch access helper using `managesBranch()` on edit/update/destroy. — `FR-ROLE`

**Tests**
- [ ] Cross-branch staff assignment rejected.
- [ ] Overnight shift stores `ends_at` next day.
- [ ] Break outside shift rejected.
- [ ] Manager cannot edit a shift in another branch (403).
- [ ] `GET /schedule/events` shape/colors correct.
- [ ] Staff sees only own shifts on `/schedule`.

**Exit criteria**
- `FR-SHIFT-1..10`, `BR-SHIFT-1..9` (except overlap/min-max, Phase 7) satisfied.
- Manual: schedule a normal shift, an overnight shift, and one with a break.

---

## Phase 6 — Coverage engine (build before UI integration)

**Goal:** the coverage algorithm is correct and independently tested.

- [ ] **P6-T1** `CoverageService::SLOT_MINUTES = 30`. — `BR-COV-2`
- [ ] **P6-T2** `rules(?branchId)` → branch → global → safe defaults. — `FR-COV-1`
- [ ] **P6-T3** `requirements(branchId, departmentId?)` with department override. — `FR-COV-2`
- [ ] **P6-T4** `forDate()`: opening-hours window (24h + overnight close), shift/break
  half-open counting, normal vs break floor, messages. — `FR-COV-3`, `BR-COV-1..8`
- [ ] **P6-T5** `summary()` → `{slots, violations, ok}`. — `FR-COV-4`
- [ ] **P6-T6** `validateShift()` → start/end, min/max, overlap (ignore self). — `FR-COV-5`
- [ ] **P6-T7** Write the **4 coverage tests first** (§15), then implement until green:
  - full coverage OK
  - lone nurse break causes break-floor violation 12:00–13:00
  - overlapping shift rejected
  - too-short shift rejected

**Tests**
- [ ] All 4 `CoverageTest` cases green.
- [ ] Extra edge cases: overnight shift spans midnight; branch open-hours clipping; 24h branch;
  no requirements configured; staff with no position.

**Exit criteria**
- Coverage service green and used by **nothing** yet (pure + tested).
- You can describe the algorithm to someone using §12.

---

## Phase 7 — Shift validation integration

**Goal:** invalid shifts cannot be saved; errors are shown in the form.

- [ ] **P7-T1** Call `CoverageService::validateShift()` in `store` and `update` (pass `$shift->id`
  on update). — `FR-SHIFT-4/5`, `BR-SHIFT-4/5`
- [ ] **P7-T2** Throw `ValidationException` with `shift` key; render errors in the form.
- [ ] **P7-T3** Ensure validation order: times → break → department → staff branch → coverage.

**Tests**
- [ ] Shift shorter than `min_shift_minutes` rejected.
- [ ] Shift longer than `max_shift_minutes` rejected.
- [ ] Overlap rejected on create; allowed when editing the same shift.
- [ ] Valid shift saves.

**Exit criteria**
- No invalid shift can be persisted through the UI or a request.

---

## Phase 8 — Leave workflow

**Goal:** staff request leave; managers/admins review it safely and correctly.

- [ ] **P8-T1** `LeaveController@index`: paginate 15, status filter, scope staff/manager/admin,
  pending count. — `FR-LEAVE-1`
- [ ] **P8-T2** `store`: validation §10, overlap check (pending/approved), pending status,
  audit `leave.requested`. — `FR-LEAVE-2`, `BR-LEAVE-1/2/6`
- [ ] **P8-T3** Implement a **real `authorizeReview()`** (this is the bug in the old code):
  - admin → any
  - manager → request's user is in manager's branch; **decide** whether self-review is allowed
    (Decision D3)
  - otherwise 403. — `BR-LEAVE-5`, gap #1
- [ ] **P8-T4** `approve`: pending only; set status/reviewer/time/notes; count overlapping shifts
  and append warning; audit. — `FR-LEAVE-3`, `BR-LEAVE-3/4`
- [ ] **P8-T5** `reject`: pending only; audit. — `FR-LEAVE-4`
- [ ] **P8-T6** `cancel`: staff own; manager branch; admin any; pending only; audit. — `FR-LEAVE-5`
- [ ] **P8-T7** Leave index Blade: request form, table, approve/reject/cancel actions.

**Tests** — all 6 `LeaveTest` cases (§15)
- [ ] submit → pending saved
- [ ] overlap rejected
- [ ] manager approves → approved + reviewer
- [ ] staff cannot approve → 403
- [ ] staff cancels own → cancelled
- [ ] staff cannot cancel another's → 403
- [ ] (extra) manager cannot review another branch's request
- [ ] (extra) cannot approve an already-reviewed request

**Exit criteria**
- `FR-LEAVE-1..7`, `BR-LEAVE-1..6` satisfied.
- No call to an undefined method anywhere (`grep` for `authorizeReview`).

---

## Phase 9 — Dashboard

**Goal:** a role-aware home page with today's operational picture.

- [ ] **P9-T1** Branch context: `user.branch_id ?? first branch`. — `FR-DASH-1`
- [ ] **P9-T2** Today's shifts (overlap day), staff own only. — `FR-DASH-2`
- [ ] **P9-T3** Pending leave (latest 5) with scope. — `FR-DASH-3`
- [ ] **P9-T4** Stats: active staff, shifts today, pending leave, standby today. — `FR-DASH-4`
- [ ] **P9-T5** Coverage summary for managers/admins only. — `FR-DASH-5`
- [ ] **P9-T6** Dashboard Blade: stat cards, shift list, coverage panel, pending leave.

**Tests**
- [ ] Manager dashboard shows "Coverage status".
- [ ] Staff dashboard does not show coverage and shows only own shifts.
- [ ] Stat counts match seeded data for today.

**Exit criteria**
- `FR-DASH-1..5` satisfied; manual check as all three roles.

---

## Phase 10 — Reports

**Goal:** hours, coverage and leave summaries for a date range.

- [ ] **P10-T1** Parse `branch/from/to` with defaults (this week, Monday–Sunday). — `FR-REP-1`
- [ ] **P10-T2** Load shifts overlapping range with scope. — `FR-REP-2`
- [ ] **P10-T3** Per-staff: count, scheduled minutes, worked minutes; sort desc. — `FR-REP-3`, `BR-REP-1`
- [ ] **P10-T4** Approved leave totals by type, inclusive days. — `FR-REP-5`, `BR-REP-2`
- [ ] **P10-T5** **Coverage for the selected range** (fix gap #17): decide whether to show per-day
  violations or "today" only; if range, aggregate daily `summary()` calls. — `FR-REP-4`
- [ ] **P10-T6** Reports Blade: filter bar, totals, per-staff table, coverage gaps, leave table.

**Tests**
- [ ] Worked minutes exclude breaks.
- [ ] Leave day totals are inclusive.
- [ ] Staff sees only own rows; manager branch-only.
- [ ] Date range filters results.

**Exit criteria**
- `FR-REP-1..6` satisfied with the range-coverage decision implemented.

---

## Phase 11 — Settings & single source of truth

**Goal:** one clear configuration model; edits actually affect behaviour.

> **Decide before coding (D1/D2 in "Decisions" below).**

- [ ] **P11-T1** **D1:** Choose coverage config source. Recommended: keep
  `staffing_requirements` as the only coverage source; keep only shift-length/rest fields in
  `scheduling_rules`. Remove or clearly label unused fields. — gaps #2/#3
- [ ] **P11-T2** Remove unused `normal_min_*` / `break_min_*` from `scheduling_rules` **or**
  make coverage read them (not both). Pick one.
- [ ] **P11-T3** `GET /settings`: global rule, branches + departments + requirements, positions,
  templates, per-branch rules.
- [ ] **P11-T4** `PUT /settings`: validation §10; create global rule if missing; audit.
- [ ] **P11-T5** `PUT /settings/requirements`: update rows; validate 0..20; audit per row.
- [ ] **P11-T6** Ensure editing a requirement **changes coverage output** (test it).
- [ ] **P11-T7** Ensure editing rule min/max **changes shift validation** (test it).
- [ ] **P11-T8** Settings Blade: forms for rules + requirement numbers.

**Tests**
- [ ] Updating Doctor `normal_min` changes coverage result.
- [ ] Updating `min_shift_minutes` changes accepted shift lengths.
- [ ] Non-admin gets 403.
- [ ] Audit rows written.

**Exit criteria**
- No configuration field is editable-but-ignored. `grep` proves each rule field has a reader.

---

## Phase 12 — Audit log wiring

**Goal:** every sensitive mutation is recorded consistently.

- [ ] **P12-T1** `AuditLog::record(action, model?, old[], new[], reason?)` with user + IP.
  — `FR-AUDIT-1`
- [ ] **P12-T2** Wire all actions listed in `FR-AUDIT-2` (branch, staff, shift, leave, settings,
  requirement).
- [ ] **P12-T3** Ensure no secrets (password) are written; use explicit field arrays.
- [ ] **P12-T4** (Optional) read-only audit viewer for admins with pagination/filter.

**Tests**
- [ ] One test per action family asserting an `audit_logs` row with correct actor/action.
- [ ] Password never appears in `old_values`/`new_values`.

**Exit criteria**
- Every mutating controller route produces exactly one meaningful audit row per change.

---

## Phase 13 — Standby duties (optional)

- [ ] **P13-T1** Decide if standby is in course scope (Decision D4).
- [ ] **P13-T2** CRUD controller + routes (`role:admin,manager`), branch scoping.
- [ ] **P13-T3** Validation: user belongs to branch; `duty_date` required; times optional and
  ordered.
- [ ] **P13-T4** Show on schedule + dashboard count (already read-only paths).
- [ ] **P13-T5** Audit `standby.created/updated/deleted`.

**Exit criteria**
- Standby can be managed end-to-end, or is explicitly declared out of scope.

---

## Phase 14 — Replacements (optional)

- [ ] **P14-T1** Decide if replacements are in scope (Decision D5).
- [ ] **P14-T2** Workflow: pick original shift → absent user (auto) → replacement user from
  standby/branch → create record.
- [ ] **P14-T3** Prevent replacement user from overlapping/duplicate assignment (reuse shift
  overlap rules).
- [ ] **P14-T4** Audit `replacement.created`.

**Exit criteria**
- Either a working replacement flow, or the table/model is removed/documented as out of scope.

---

## Phase 15 — Hardening & release

- [ ] **P15-T1** Full suite green: `php artisan test` (all feature tests + coverage edge cases).
- [ ] **P15-T2** `php artisan migrate:fresh --seed` on a clean DB; log in with every demo role.
- [ ] **P15-T3** Security pass: CSRF on all mutations, 403 on cross-branch, throttle login,
  no mass-assignment holes, no password leakage. — `NFR-SEC`
- [ ] **P15-T4** Concurrency pass: decide on a DB-level guard for shift overlap (unique index or
  transaction lock); document the chosen approach. — gap #26
- [ ] **P15-T5** Timezone pass: either honor `branch.timezone` or remove the unused column
  (Decision D6). — gap #25
- [ ] **P15-T6** Performance smoke: a month of shifts for 20 staff loads acceptably.
- [ ] **P15-T7** Write final `README.md` (setup, accounts, features, known limits) + update
  `REQUIREMENTS.md` if the implementation diverged.
- [ ] **P15-T8** Deploy checklist: `.env` values, `migrate --force`, keep `.env` out of Git.
- [ ] **P15-T9** Tag `v1.0`.

**Exit criteria**
- Green tests, reproducible seed, documented setup, and a manual demo script that covers every
  FR in one pass.

---

## Cross-cutting decisions (make these explicit)

| ID | Decision | Recommended | Affects |
|---|---|---|---|
| **D1** | One coverage config source | `staffing_requirements` only; trim `scheduling_rules` | Phase 11 |
| **D2** | Keep `max_weekly_minutes` / `min_rest_minutes`? | Either enforce them in `validateShift` or delete them | Phases 7/11 |
| **D3** | Can managers review their own leave? | No — block self-review | Phase 8 |
| **D4** | Is standby in scope? | Only if the course demo needs it | Phase 13 |
| **D5** | Are replacements in scope? | Probably out; document/remove | Phase 14 |
| **D6** | Per-branch timezone? | Keep single app timezone; drop/ignore branch tz for now | Phase 15 |
| **D7** | Should approved leave block shift creation? | Yes — reject shift overlapping approved leave | Phases 7/8 |
| **D8** | One break per shift or many? | UI one; schema many is fine (document it) | Phase 5 |

> Record the final answer to each decision at the top of `REQUIREMENTS.md` (or a short
> `DECISIONS.md`) so future work stays consistent.

---

## Global Definition of Done (applies to every task)

A task is done only when **all** are true:

1. Code implements the referenced `FR/BR` behaviour, including edge cases.
2. Automated test(s) cover the happy path **and** at least one failure path.
3. `php artisan test` is green.
4. No new dead fields, TODOs, or undefined method calls (run:
   `grep -rn "TODO\|FIXME" app`, and `php -l` / `pint --test`).
5. Authorization tested for the "wrong role / wrong branch" case.
6. If it mutates data, an `audit_logs` row is written (after Phase 12).
7. Manual smoke test performed with the relevant demo account(s).

---

## First three tasks to start right now

1. **P0-T1/T3/T5** — spin up a clean Laravel 12 project with MySQL + SQLite test config.
2. **P1** — write all 13 migrations and models; run `migrate:fresh`.
3. **P2** — login/logout + `role` middleware; get the 4 auth tests green.

Then stop and tag `m0-foundation` / `m1-schema` / `m2-auth` before moving on.
