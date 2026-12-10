<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\User;
use App\Services\CoverageService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        $branch = $this->resolveBranch($request, $actor);

        [$from, $to] = $this->range($request);

        $shifts = Shift::query()
            ->with(['user.position', 'breaks'])
            ->where('branch_id', $branch->id)
            ->where('status', '!=', 'cancelled')
            ->between($from->copy()->startOfDay(), $to->copy()->addDay()->startOfDay())
            ->when($actor->role === 'staff', fn ($query) => $query->where('user_id', $actor->id))
            ->get();

        $leaves = LeaveRequest::query()
            ->with('user')
            ->where('status', 'approved')
            ->whereHas('user', function ($query) use ($branch, $actor) {
                $query->where('branch_id', $branch->id);

                if ($actor->role === 'staff') {
                    $query->whereKey($actor->id);
                }
            })
            ->where('starts_on', '<=', $to->toDateString())
            ->where('ends_on', '>=', $from->toDateString())
            ->get();

        $shiftGroups = $shifts->groupBy('user_id');
        $leaveGroups = $leaves->groupBy('user_id');

        $userIds = $shiftGroups->keys()->merge($leaveGroups->keys())->unique();

        $users = User::query()
            ->with('position')
            ->whereIn('id', $userIds)
            ->orderBy('name')
            ->get();

        $coverage = app(CoverageService::class);

        $rows = $users->map(function (User $user) use ($shiftGroups, $leaveGroups, $from, $to, $coverage) {
            $userShifts = $shiftGroups->get($user->id, collect());
            $workedMinutes = (int) $userShifts->sum(fn (Shift $shift) => $shift->workedMinutes());

            return [
                'user' => $user,
                'shifts' => $userShifts->count(),
                'scheduled_minutes' => (int) $userShifts->sum(fn (Shift $shift) => $shift->durationMinutes()),
                'worked_minutes' => $workedMinutes,
                'overtime_minutes' => (int) $userShifts->sum(fn (Shift $shift) => $coverage->overtimeMinutes($shift)),
                'leave_days' => $this->leaveDaysInRange($leaveGroups->get($user->id, collect()), $from, $to),
                'leave_left' => max(0, $user->leaveAllowance() - $user->leaveDaysUsed()),
            ];
        })->sortByDesc('worked_minutes')->values();

        $leaveByType = $leaves
            ->groupBy('leave_type')
            ->map(fn ($group, $type) => [
                'type' => $type,
                'requests' => $group->count(),
                'days' => $this->leaveDaysInRange($group, $from, $to),
            ])
            ->sortByDesc('days')
            ->values();

        $coverageDays = $this->coverageDays($branch, $from, $to, $coverage);

        $totals = [
            'shifts' => $rows->sum('shifts'),
            'scheduled_minutes' => $rows->sum('scheduled_minutes'),
            'worked_minutes' => $rows->sum('worked_minutes'),
            'overtime_minutes' => $rows->sum('overtime_minutes'),
            'leave_days' => $rows->sum('leave_days'),
        ];

        return view('reports.index', [
            'actor' => $actor,
            'branch' => $branch,
            'branches' => $actor->isAdmin() ? Branch::query()->orderBy('name')->get() : collect(),
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totals' => $totals,
            'leaveByType' => $leaveByType,
            'coverageDays' => $coverageDays,
            'hours' => fn (int $minutes): string => $this->formatHours($minutes),
        ]);
    }

    private function formatHours(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours === 0) {
            return $mins.'m';
        }

        return $mins === 0 ? $hours.'h' : $hours.'h '.$mins.'m';
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(Request $request): array
    {
        $from = $request->filled('from')
            ? Carbon::parse($request->string('from'))->startOfDay()
            : now()->startOfMonth();

        $to = $request->filled('to')
            ? Carbon::parse($request->string('to'))->startOfDay()
            : now()->startOfDay();

        if ($to->lessThan($from)) {
            [$from, $to] = [$to, $from];
        }

        if ($from->diffInDays($to) > 366) {
            $to = $from->copy()->addDays(366);
        }

        return [$from, $to];
    }

    private function resolveBranch(Request $request, User $actor): Branch
    {
        if ($actor->isAdmin()) {
            $id = $request->integer('branch') ?: Branch::query()->orderBy('id')->value('id');
            $branch = $id ? Branch::query()->find($id) : null;
        } else {
            $branch = $actor->branch_id ? Branch::query()->find($actor->branch_id) : null;
        }

        abort_if($branch === null, 404);

        return $branch;
    }

    /**
     * Inclusive days of a set of leaves that fall inside the report range.
     */
    private function leaveDaysInRange($leaves, Carbon $from, Carbon $to): int
    {
        return (int) $leaves->sum(function (LeaveRequest $leave) use ($from, $to) {
            $start = $leave->starts_on->greaterThan($from) ? $leave->starts_on->copy() : $from->copy();
            $end = $leave->ends_on->lessThan($to) ? $leave->ends_on->copy() : $to->copy();

            if ($end->lessThan($start)) {
                return 0;
            }

            return (int) $start->diffInDays($end) + 1;
        });
    }

    /**
     * Per-day coverage gaps for completed days in the range.
     *
     * @return array<int, array{date: Carbon, gaps: int, sample: string}>
     */
    private function coverageDays(Branch $branch, Carbon $from, Carbon $to, CoverageService $coverage): array
    {
        $end = $to->greaterThan(now()->startOfDay()) ? now()->startOfDay() : $to->copy();

        if ($from->greaterThan($end)) {
            return [];
        }

        $days = [];

        for ($day = $from->copy(); $day->lessThanOrEqualTo($end); $day->addDay()) {
            $summary = $coverage->summary($branch->id, $day->copy());

            if ($summary['ok']) {
                continue;
            }

            $first = $summary['violations'][0];

            $days[] = [
                'date' => $day->copy(),
                'gaps' => count($summary['violations']),
                'sample' => $first['time']->format('H:i').' — '.implode(' ', $first['messages']),
            ];
        }

        return $days;
    }
}
