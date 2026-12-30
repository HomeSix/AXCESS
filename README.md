# AXCESS

Clinic staff scheduling with **coverage validation** — a small multi-branch clinic group can
build weekly/monthly rosters, approve leave, track standby and replacements, and check that the
required number of doctors and nurses are actually *working* (not on break) at every point of
the opening day.

Rebuilt from scratch against `REQUIREMENTS.md`; every phase is verified by tests.

---

## Stack

| Area | Choice |
|---|---|
| PHP | 8.2+ (developed on 8.5) |
| Framework | Laravel 12 |
| Database (dev) | MySQL / MariaDB — database `axcess`, `utf8mb4_unicode_ci` |
| Database (tests) | SQLite in-memory |
| Frontend | Blade + Tailwind CDN + Alpine CDN (no build step) |
| Auth | Session (email + password) and Google OAuth (existing accounts only) |
| Timezone | `Asia/Kuala_Lumpur` (`APP_TIMEZONE`) |

---

## Setup

```bash
# 1. Database (XAMPP example)
#    start MySQL, then:
/opt/lampp/bin/mysql -u root -e "CREATE DATABASE axcess CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. App
composer install
cp .env.example .env
php artisan key:generate

# 3. Configure .env
#    DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306,
#    DB_DATABASE=axcess, DB_USERNAME=root, DB_PASSWORD=

# 4. Schema + demo data
php artisan migrate:fresh --seed

# 5. Run
php artisan serve
```

Open http://127.0.0.1:8000 — you are redirected to `/login`.

### Required PHP extensions

`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, and **`pdo_sqlite`** for the test suite.

---

## Demo accounts

Password for every account: `password`.

| Role | Email | Scope |
|---|---|---|
| Admin | `admin@axcess.test` | all branches, settings, audit |
| Manager | `manager@axcess.test` | Main Clinic |
| Manager | `north.manager@axcess.test` | North Clinic |
| Staff | `doctor1@axcess.test` … `doctor4@axcess.test` | own schedule |
| Staff | `nurse1@axcess.test` … `nurse5@axcess.test` | own schedule |
| Staff | `reception@axcess.test` | own schedule |
| Staff | `north.doctor@axcess.test`, `north.doctor2@axcess.test` | North |
| Staff | `north.nurse1@axcess.test` … `north.nurse4@axcess.test` | North |
| Staff | `north.reception@axcess.test` | North |

The login page has a demo panel that fills these in (remove it before a real deployment).

---

## What each role can do

### Admin
- Manage branches (create provisions department, requirements and templates automatically)
- Manage staff in any branch, any role; set per-staff leave allowance
- Schedule shifts in any branch, reassign shifts
- Manage standby duties
- Approve/reject/cancel leave
- Reports, settings (rules, coverage requirements, position allowances), audit log

### Manager
- Bound to their own branch everywhere
- Create/edit/delete shifts and standby duties for their branch
- Create/edit/delete **staff only** (`role=staff`, own branch) — cannot escalate roles
- Approve/reject leave in their branch, but **not their own**
- Reports and dashboard for their branch

### Staff
- See only their own shifts and leave
- Request leave, cancel their own pending requests
- See their leave allowance balance
- Can toggle week/month view for themselves without changing the branch default

---

## Core rules

### Coverage engine (`App\Services\CoverageService`)

- 30-minute slots across the branch's opening window.
- A person counts as **working** unless a break covers the slot.
- Required staff per position comes from `staffing_requirements`
  (a department-specific row overrides the branch-wide row).
- While someone of a position is on break the requirement relaxes to `break_min`, but is
  **clamped to `1..normal_min`** — a misconfigured `0` can never create an uncovered hole.
- `normal_min = 0` means the position is not required at all.
- 24-hour branches are judged for the whole day; overnight shifts are judged per calendar day.
- **Cancelled shifts never count** (replacement shifts do).

### Overtime

Worked minutes (shift minus breaks) that fall **outside** the opening window are reported as
overtime. They are tracked separately and never affect coverage requirements.

### Shift validation

Applied on create/update, in this order: times → break inside shift → department belongs to
branch → staff belongs to branch → length (`min`/`max`) → overlap → approved leave → weekly cap
→ minimum rest. Reassignments reuse the availability checks (overlap, weekly cap, rest) without
re-checking the shift length, since the shift already exists.

### Leave

- Types: annual, sick, emergency, unpaid, other. Reason required.
- Overlap with existing pending/approved leave is rejected.
- Approving cancels the staff member's overlapping shifts, marks those days **On leave** on the
  schedule, and lists the slots under **Cover needed** so a manager can assign a replacement
  (the cancelled shift can be reassigned once).
- Allowance = per-staff override → position default → 14 days. Only **approved** leave counts;
  pending is shown but not deducted. Counters reset each calendar year.

### Replacements

Reassigning a shift: the original becomes `cancelled`, a real shift is created for the
replacement (same times/department/breaks), and a `replacements` row links original → absent →
replacement. The replacement's overlap/weekly/rest rules are enforced.

---

## Week vs month view

`branches.schedule_view` stores the branch default (`week` or `month`). A manager/admin changing
the view saves it for the whole branch. Staff can change it for their own viewing only.

---

## Google sign-in (optional)

1. Create an OAuth client in Google Cloud Console.
2. Set in `.env`:

```env
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

3. The "Continue with Google" button appears automatically.

Only accounts that already exist in AXCESS can sign in with Google (matched by Google id, then
by email). There is no self-registration.

---

## Help page and multimedia

`/help` (every signed-in user, "Help" in the side rail) holds the site's multimedia:
five illustrated screens and two captioned videos with transcripts.

The files are generated illustrations of each screen and short captioned text videos.
To swap in real screenshots or recordings, replace each file in place and keep its name:

| File | Real version would be |
| --- | --- |
| `public/images/help/roster-week.png` | Screenshot of Schedule, week view |
| `public/images/help/today-coverage.png` | Screenshot of the Today board |
| `public/images/help/leave-form.png` | Screenshot of the new leave request form |
| `public/images/help/leave-approval.png` | Screenshot of a manager's pending leave list |
| `public/images/help/standby-list.png` | Screenshot of the Standby list |
| `public/media/help/leave-walkthrough.mp4` | Screen recording (~24 s, H.264 MP4) of requesting leave |
| `public/media/help/leave-walkthrough-poster.png` | First frame of that recording |
| `public/media/help/leave-walkthrough.en.vtt` | Captions retimed to the new recording |
| `public/media/help/handover-briefing.mp4` | Recorded handover briefing (~18 s, H.264 MP4) |
| `public/media/help/handover-briefing-poster.png` | First frame of that recording |
| `public/media/help/handover-briefing.en.vtt` | Captions retimed to the new recording |

After replacing a file, update its alt text, caption or transcript in
`resources/views/help/index.blade.php` so the text matches what the file actually shows or says.

## Testing

```bash
php artisan test
```

- Feature tests cover auth, branches, staff, shifts, shift validation, coverage, leave,
  dashboard, reports, settings, audit, standby, replacements and security.
- Tests run on SQLite in-memory, so they are independent of the dev database.

---

## Deployment checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, fresh `APP_KEY`
- [ ] `APP_URL` set to the real URL
- [ ] Database credentials in `.env` (never commit `.env`)
- [ ] `php artisan migrate --force`
- [ ] `php artisan config:cache` / `route:cache` (if using OPcache)
- [ ] Remove the demo-accounts panel from `resources/views/auth/login.blade.php`
- [ ] Configure Google OAuth redirect for the production domain (or leave blank to hide it)
- [ ] Web server points at `public/`
- [ ] Mail stays on `log` unless email is actually required (no email is sent by the app)

---

## Known limits (deliberate)

- No registration, password reset, profile page or email verification.
- No branch delete, no department/position CRUD screens (seeded/provisioned only).
- No drag-and-drop scheduling, no notifications, no exports.
- One break per shift in the UI (schema supports many).
- No per-branch timezone: the app runs on a single timezone (`Asia/Kuala_Lumpur`).
- Coverage runs in PHP per 30-minute slot; fine for this scale, not for thousands of shifts.
