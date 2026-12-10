<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\SchedulingRule;
use App\Models\Shift;
use App\Models\StaffingRequirement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CoverageService
{
    public const SLOT_MINUTES = 30;

    /**
     * Resolve the scheduling rule for a branch (branch → global → defaults).
     */
    public function rules(?int $branchId): SchedulingRule
    {
        return SchedulingRule::forBranch($branchId);
    }

    /**
     * One effective requirement per position.
     * A department-specific row overrides the branch-wide row for that department.
     *
     * @return Collection<int, StaffingRequirement>
     */
    public function requirements(int $branchId, ?int $departmentId = null): Collection
    {
        $rows = StaffingRequirement::query()
            ->with('position')
            ->where('branch_id', $branchId)
            ->where(function ($query) use ($departmentId) {
                $query->whereNull('department_id');

                if ($departmentId !== null) {
                    $query->orWhere('department_id', $departmentId);
                }
            })
            ->get();

        return $rows
            ->groupBy('position_id')
            ->map(function (Collection $group) use ($departmentId) {
                if ($departmentId !== null) {
                    $override = $group->first(
                        fn (StaffingRequirement $row) => (int) $row->department_id === $departmentId
                    );

                    if ($override !== null) {
                        return $override;
                    }
                }

                return $group->first(
                    fn (StaffingRequirement $row) => $row->department_id === null
                );
            })
            ->filter()
            ->values();
    }

    /**
     * The opening window the branch is judged on for a given calendar date.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function window(Branch $branch, \DateTimeInterface $date): array
    {
        $day = Carbon::instance($date)->copy()->startOfDay();

        if ($branch->is_24_hours) {
            return [$day, $day->copy()->addDay()];
        }

        $opens = substr((string) $branch->opens_at, 0, 5);
        $closes = substr((string) $branch->closes_at, 0, 5);

        $start = $day->copy()->setTimeFromTimeString($opens);
        $end = $day->copy()->setTimeFromTimeString($closes);

        // Closing time at or before opening time means the branch closes after midnight.
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return [$start, $end];
    }

    /**
     * Slot-by-slot coverage for one date.
     *
     * @return list<array{
     *     time: Carbon,
     *     on_shift: array<string, int>,
     *     on_break: array<string, int>,
     *     working: array<string, int>,
     *     ok: bool,
     *     messages: list<string>
     * }>
     */
    public function forDate(int $branchId, \DateTimeInterface $date, ?int $departmentId = null): array
    {
        $branch = Branch::query()->findOrFail($branchId);

        [$windowStart, $windowEnd] = $this->window($branch, $date);

        $shifts = Shift::query()
            ->with(['user.position', 'breaks'])
            ->where('branch_id', $branchId)
            ->where('status', '!=', 'cancelled')
            ->when($departmentId !== null, fn ($query) => $query->where('department_id', $departmentId))
            ->where('starts_at', '<', $windowEnd)
            ->where('ends_at', '>', $windowStart)
            ->get();

        $requirements = $this->requirements($branchId, $departmentId);

        $slots = [];

        for ($cursor = $windowStart->copy(); $cursor->lessThan($windowEnd); $cursor->addMinutes(self::SLOT_MINUTES)) {
            $onShift = [];
            $onBreak = [];
            $working = [];

            foreach ($shifts as $shift) {
                if ($shift->starts_at->greaterThan($cursor) || $shift->ends_at->lessThanOrEqualTo($cursor)) {
                    continue;
                }

                $slug = $shift->user?->position?->slug ?? 'unassigned';
                $onShift[$slug] = ($onShift[$slug] ?? 0) + 1;

                $isOnBreak = $shift->breaks->contains(
                    fn ($break) => $break->starts_at->lessThanOrEqualTo($cursor) && $break->ends_at->greaterThan($cursor)
                );

                if ($isOnBreak) {
                    $onBreak[$slug] = ($onBreak[$slug] ?? 0) + 1;
                } else {
                    $working[$slug] = ($working[$slug] ?? 0) + 1;
                }
            }

            $messages = [];

            foreach ($requirements as $requirement) {
                $slug = $requirement->position?->slug;

                if ($slug === null) {
                    continue;
                }

                $normal = (int) $requirement->normal_min;

                // A position with no normal requirement is simply not covered here.
                if ($normal === 0) {
                    continue;
                }

                $onBreakForPosition = ($onBreak[$slug] ?? 0) > 0;

                // While someone is on break the requirement may relax, but never to zero
                // and never above the normal minimum.
                $required = $onBreakForPosition
                    ? max(1, min((int) $requirement->break_min, $normal))
                    : $normal;

                $actual = $working[$slug] ?? 0;

                if ($actual < $required) {
                    $messages[] = sprintf(
                        '%s: %d working, %d required%s',
                        $requirement->position->name,
                        $actual,
                        $required,
                        $onBreakForPosition ? ' during break' : '',
                    );
                }
            }

            $slots[] = [
                'time' => $cursor->copy(),
                'on_shift' => $onShift,
                'on_break' => $onBreak,
                'working' => $working,
                'ok' => $messages === [],
                'messages' => $messages,
            ];
        }

        return $slots;
    }

    /**
     * @return array{slots: array, violations: array, ok: bool}
     */
    public function summary(int $branchId, \DateTimeInterface $date, ?int $departmentId = null): array
    {
        $slots = $this->forDate($branchId, $date, $departmentId);

        $violations = array_values(array_filter($slots, fn (array $slot) => ! $slot['ok']));

        return [
            'slots' => $slots,
            'violations' => $violations,
            'ok' => $violations === [],
        ];
    }

    /**
     * Validate one shift's length and overlap. Returns a list of human-readable errors.
     *
     * @param  array{user_id: int|string, branch_id: int|string, starts_at: \DateTimeInterface|string, ends_at: \DateTimeInterface|string}  $data
     * @return list<string>
     */
    public function validateShift(array $data, ?int $ignoreShiftId = null): array
    {
        $errors = [];

        $start = Carbon::parse($data['starts_at']);
        $end = Carbon::parse($data['ends_at']);

        if ($end->lessThanOrEqualTo($start)) {
            return ['The end time must be after the start time.'];
        }

        $rules = $this->rules((int) $data['branch_id']);
        $minutes = (int) round(($end->getTimestamp() - $start->getTimestamp()) / 60);

        if ($minutes < $rules->min_shift_minutes) {
            $errors[] = "Shift is shorter than the {$rules->min_shift_minutes}-minute minimum.";
        }

        if ($minutes > $rules->max_shift_minutes) {
            $errors[] = "Shift is longer than the {$rules->max_shift_minutes}-minute maximum.";
        }

        return array_merge($errors, $this->validateAssignment($data, $ignoreShiftId));
    }

    /**
     * Availability checks for assigning an existing shift to a staff member:
     * overlap, weekly cap and rest. No length checks.
     *
     * @param  array{user_id: int|string, branch_id: int|string, starts_at: \DateTimeInterface|string, ends_at: \DateTimeInterface|string}  $data
     * @return list<string>
     */
    public function validateAssignment(array $data, ?int $ignoreShiftId = null): array
    {
        $errors = [];

        $start = Carbon::parse($data['starts_at']);
        $end = Carbon::parse($data['ends_at']);

        if ($end->lessThanOrEqualTo($start)) {
            return ['The end time must be after the start time.'];
        }

        $rules = $this->rules((int) $data['branch_id']);
        $minutes = (int) round(($end->getTimestamp() - $start->getTimestamp()) / 60);

        $overlaps = Shift::query()
            ->where('user_id', $data['user_id'])
            ->where('status', '!=', 'cancelled')
            ->when($ignoreShiftId !== null, fn ($query) => $query->whereKeyNot($ignoreShiftId))
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();

        if ($overlaps) {
            $errors[] = 'This staff member already has an overlapping shift.';
        }

        $weekStart = $start->copy()->startOfWeek();
        $weekEnd = $weekStart->copy()->addWeek();

        $weeklyMinutes = (int) Shift::query()
            ->where('user_id', $data['user_id'])
            ->where('status', '!=', 'cancelled')
            ->when($ignoreShiftId !== null, fn ($query) => $query->whereKeyNot($ignoreShiftId))
            ->where('starts_at', '<', $weekEnd)
            ->where('ends_at', '>', $weekStart)
            ->get()
            ->sum(fn (Shift $shift) => $shift->durationMinutes());

        if ($weeklyMinutes + $minutes > $rules->max_weekly_minutes) {
            $errors[] = sprintf(
                'This shift would exceed the %s-hour weekly maximum.',
                rtrim(rtrim(number_format($rules->max_weekly_minutes / 60, 1), '0'), '.'),
            );
        }

        $previous = Shift::query()
            ->where('user_id', $data['user_id'])
            ->where('status', '!=', 'cancelled')
            ->when($ignoreShiftId !== null, fn ($query) => $query->whereKeyNot($ignoreShiftId))
            ->where('ends_at', '<=', $start)
            ->orderByDesc('ends_at')
            ->first();

        if ($previous !== null) {
            $gap = (int) round(($start->getTimestamp() - $previous->ends_at->getTimestamp()) / 60);

            if ($gap < $rules->min_rest_minutes) {
                $errors[] = sprintf(
                    'At least %s hours of rest are required after the previous shift.',
                    rtrim(rtrim(number_format($rules->min_rest_minutes / 60, 1), '0'), '.'),
                );
            }
        }

        $next = Shift::query()
            ->where('user_id', $data['user_id'])
            ->where('status', '!=', 'cancelled')
            ->when($ignoreShiftId !== null, fn ($query) => $query->whereKeyNot($ignoreShiftId))
            ->where('starts_at', '>=', $end)
            ->orderBy('starts_at')
            ->first();

        if ($next !== null) {
            $gap = (int) round(($next->starts_at->getTimestamp() - $end->getTimestamp()) / 60);

            if ($gap < $rules->min_rest_minutes) {
                $errors[] = sprintf(
                    'At least %s hours of rest are required before the next shift.',
                    rtrim(rtrim(number_format($rules->min_rest_minutes / 60, 1), '0'), '.'),
                );
            }
        }

        return $errors;
    }

    /**
     * Worked minutes that fall outside the branch opening window.
     * Recorded separately from coverage — it never affects requirement checks.
     */
    public function overtimeMinutes(Shift $shift): int
    {
        $branch = $shift->branch ?? Branch::query()->find($shift->branch_id);

        if ($branch === null) {
            return 0;
        }

        $startsAt = $shift->starts_at->copy();
        $endsAt = $shift->ends_at->copy();
        $breaks = $shift->relationLoaded('breaks') ? $shift->breaks : $shift->breaks()->get();

        $insideSeconds = 0;
        $day = $startsAt->copy()->startOfDay();
        $lastDay = $endsAt->copy()->subSecond()->startOfDay();

        while ($day->lessThanOrEqualTo($lastDay)) {
            [$windowStart, $windowEnd] = $this->window($branch, $day);

            $insideStart = $startsAt->greaterThan($windowStart) ? $startsAt->copy() : $windowStart->copy();
            $insideEnd = $endsAt->lessThan($windowEnd) ? $endsAt->copy() : $windowEnd->copy();

            if ($insideEnd->greaterThan($insideStart)) {
                $insideSeconds += $insideEnd->getTimestamp() - $insideStart->getTimestamp();

                foreach ($breaks as $break) {
                    $breakStart = $break->starts_at->greaterThan($insideStart) ? $break->starts_at->copy() : $insideStart->copy();
                    $breakEnd = $break->ends_at->lessThan($insideEnd) ? $break->ends_at->copy() : $insideEnd->copy();

                    if ($breakEnd->greaterThan($breakStart)) {
                        $insideSeconds -= $breakEnd->getTimestamp() - $breakStart->getTimestamp();
                    }
                }
            }

            $day->addDay();
        }

        $workedMinutes = $shift->workedMinutes();
        $insideMinutes = (int) round($insideSeconds / 60);

        return max(0, $workedMinutes - $insideMinutes);
    }
}
