# AXCESS — Manual Check

Walk this in order before a demo or release. Every step lists what you do and what you must see.
Anything that disagrees is a bug — note the step number and report it.

**Setup:** app running (`php artisan serve`), database freshly seeded
(`php artisan migrate:fresh --seed`), every account's password is `password`.

---

## 1. Admin — `admin@axcess.test`

| # | Do this | Expect |
|---|---|---|
| 1.1 | Log in | Land on dashboard |
| 1.2 | Look at the dashboard | Coverage panel shows **Coverage OK**; 4 stat cards; branch dropdown in the header |
| 1.3 | Switch the branch dropdown | Page reloads with that branch's numbers |
| 1.4 | Go to **Settings** → change **Minimum shift** 240 → 300 → Save | Success banner; setting persists after refresh |
| 1.5 | Go to **Schedule** → **Add shift** → 08:00–12:00 | Rejected: *"Shift is shorter than the 300-minute minimum."* |
| 1.6 | Settings → put **Minimum shift** back to 240 | Saved |
| 1.7 | **Branches** → **Add branch**: `Test Clinic`, code `TEST`, 08:00–18:00 → Create | Success banner |
| 1.8 | Open **Settings** | Test Clinic listed with 1 department, Doctor + Nurse requirements, 3 templates |
| 1.9 | **Staff** → **Add staff** in Test Clinic, role staff, leave days = 20 | Created; row shows Test Clinic |
| 1.10 | Edit that staff member | Leave field shows 20 |
| 1.11 | **Audit log** | Entries for branch.created, settings.updated, settings.requirement.updated, staff.created |
| 1.12 | Filter the audit log by action `staff.created` | Only those rows |
| 1.13 | Open a staff member's form → set **Status** = inactive → Save | Row is dimmed / marked inactive |
| 1.14 | Delete `Test Clinic` staff member | Removed; audit has staff.deleted |
| 1.15 | Try to delete **your own admin account** | Blocked: *"You cannot delete your own account."* |

---

## 2. Manager — `manager@axcess.test`

| # | Do this | Expect |
|---|---|---|
| 2.1 | Log in | Dashboard says **Today at Main Clinic** |
| 2.2 | **Staff** | Only Main Clinic people; no branch filter |
| 2.3 | Manually open `/staff/<north staff id>/edit` | **403** |
| 2.4 | **Staff** → Add staff | No role picker, no branch picker; branch panel shows Main Clinic |
| 2.5 | Create staff with role/branch attempts in dev tools (optional) | Account created as `staff` in Main Clinic regardless |
| 2.6 | **Schedule** → Week/Month toggle | View switches |
| 2.7 | Note the view, log out, log in as `doctor1@axcess.test` | Staff opens the **same** view you chose |
| 2.8 | Add shift → choose **Night** template | Times fill 22:00–08:00; amber note "Ends after midnight (next day)" |
| 2.9 | Add break 02:00–03:00 to that overnight shift → save | Saves; break sits on the next calendar day |
| 2.10 | Add a second shift for the same person overlapping | Rejected: *"overlapping shift"* |
| 2.11 | Add a shift for someone on **approved** leave | Rejected: *"on approved leave on that date"* |
| 2.12 | Add a shift for someone with **pending** leave | Allowed |
| 2.13 | Create a 5-hour shift (240 min is min) | Allowed |
| 2.14 | Open a shift → **Reassign** → pick another branch staff | Not offered; only same-branch people listed |
| 2.15 | Reassign to a free doctor | Original strike-through **Reassigned to X**; new shift appears in their column |
| 2.16 | Reassign to a doctor who already works that time | Rejected with overlap message |
| 2.17 | **Standby** → Add duty 08:00–18:00 | Saved |
| 2.18 | Open **Schedule** for that week | Standby card lists the duty |
| 2.19 | Dashboard | **Standby today** count matches |
| 2.20 | Edit the standby duty's date, then delete it | Updated, then removed; audit shows standby.updated / standby.deleted |
| 2.21 | **Leave** → approve the pending seeded request | Approved; reviewer = you; note warns about overlapping shifts if any |
| 2.22 | Submit leave for **yourself**, then try to approve it | **403** (managers cannot review their own leave) |
| 2.23 | **Reports** → set From = 1st of month, To = today | Tables load |
| 2.24 | Check **Worked < Scheduled** for someone with a break | Yes, by the break length |
| 2.25 | Look at the **Overtime** column | Non-zero only for shifts outside opening hours |
| 2.26 | Change the date range to a past month | Numbers change accordingly |

---

## 3. Staff — `doctor1@axcess.test`

| # | Do this | Expect |
|---|---|---|
| 3.1 | Log in | Dashboard **Your day**: own shifts, leave-left card, next shift |
| 3.2 | Look for a coverage panel | **Not present** |
| 3.3 | **Schedule** | Only your own shifts |
| 3.4 | Toggle Week/Month | Your view changes |
| 3.5 | Log back in as the manager | Manager's view is unchanged (staff toggle is personal) |
| 3.6 | **Leave** → submit a request (type, dates, reason) | Saved as pending |
| 3.7 | Submit a request with an empty reason | Rejected (reason required) |
| 3.8 | Submit a request overlapping your existing leave | Rejected on From date |
| 3.9 | Cancel your pending request | Status cancelled |
| 3.10 | Request again, then log in as another staff member and try to cancel it | **403** |
| 3.11 | Open `/staff`, `/settings`, `/audit`, `/standby`, `/reports` | Staff can see `/reports` (own row only); 403 on the rest |
| 3.12 | Open `/schedule/create` | **403** |

---

## 4. Security and edge cases

| # | Do this | Expect |
|---|---|---|
| 4.1 | Log out → open `/` | Redirect to `/login` |
| 4.2 | While logged in, open `/login` | Redirect to dashboard |
| 4.3 | Enter a wrong password 6 times | 6th attempt returns **429 Too Many Requests** |
| 4.4 | Wait a minute, log in normally | Works again |
| 4.5 | Open `/up` | 200 OK |
| 4.6 | Google button on login | Hidden while `GOOGLE_CLIENT_ID` is empty |
| 4.7 | Open `/settings` as manager | 403 |
| 4.8 | Open `/audit` as manager | 403 |

---

## 5. Reset before a demo

```bash
php artisan migrate:fresh --seed
php artisan cache:clear
```

This restores 20 users, 2 branches, 71 shifts, 2 standby duties, 2 leave requests.
Demo accounts: `admin@axcess.test`, `manager@axcess.test`, `doctor1@axcess.test` (password `password`).

---

## Automated equivalent

```bash
php artisan test
```

128 tests across auth, branches, staff, shifts, validation, coverage, leave, dashboard,
reports, settings, audit, standby, replacements and security.
