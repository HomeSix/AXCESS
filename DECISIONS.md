# AXCESS — Decisions

Answers to the open questions from `BUILD_CHECKLIST.md`. Keep this in sync if behaviour changes.

| ID | Decision | Final answer |
|---|---|---|
| **D1** | One coverage config source | **`staffing_requirements` only.** `normal_min_*` / `break_min_*` columns were removed from `scheduling_rules` in migration `000017`. |
| **D2** | Keep `max_weekly_minutes` / `min_rest_minutes`? | **Keep and enforce.** Both are checked in `CoverageService::validateShift()`. `0` disables the check. |
| **D3** | Can managers review their own leave? | **No.** Managers get 403 on their own request; admins may review their own. |
| **D4** | Is standby in scope? | **Yes, fully.** CRUD for admin/manager, branch-scoped, audited, shown on the schedule and dashboard. |
| **D5** | Are replacements in scope? | **Yes, fully.** Reassigning cancels the original shift, creates a real replacement shift (so coverage stays correct) and writes a `replacements` row. Dormant schema was not acceptable. |
| **D6** | Per-branch timezone? | **No.** Single app timezone. The unused `branches.timezone` column was removed in migration `000018`. |
| **D7** | Should approved leave block shift creation? | **Yes.** Creating/updating a shift that overlaps the staff member's approved leave is rejected. Pending leave does not block. |
| **D8** | One break per shift or many? | **Schema supports many; the UI creates one.** |

## Additional decisions

- **Break floor:** while someone of a position is on break, required staff is
  `max(1, min(break_min, normal_min))`. A `break_min` of `0` cannot create a hole, and
  `break_min` above `normal_min` is rejected by settings validation.
- **`normal_min = 0`:** the position is not required at all (even during breaks).
- **Overtime:** worked minutes outside the branch opening window, reported separately; never
  part of coverage.
- **Cancelled shifts:** excluded from coverage, overlap checks, weekly caps, rest checks,
  reports, dashboard counts and schedule availability — except they are still displayed on the
  schedule with a "Reassigned" marker.
- **View preference:** `branches.schedule_view` is the branch default; managers/admins change it
  for everyone, staff change it only for themselves.
- **Shift status:** the UI does not expose a status dropdown. `shifts.status` exists and is used
  by the replacement flow (`scheduled` / `cancelled`).
- **Concurrency (gap #26):** shift creation, update and reassignment run inside a transaction
  that takes `SELECT ... FOR UPDATE` on the target staff row before the overlap check, so two
  concurrent requests for the same person cannot both pass. No unique DB index is used because
  MySQL cannot express time-range uniqueness without triggers.
- **Leave allowance:** per-staff override → position default → 14 days. Only approved leave
  counts against the balance; reset yearly.
- **Audit:** every mutating feature writes exactly one meaningful `audit_logs` row per change.
  Auth events (`auth.login`, `auth.logout`, `auth.login.failed`, `auth.google.login`) are also
  recorded. Passwords are never written.
