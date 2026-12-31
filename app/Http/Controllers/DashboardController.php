<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\StandbyDuty;
use App\Models\User;
use App\Services\CoverageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        $branch = $this->resolveBranch($request, $actor);

        $dayStart = now()->startOfDay();
        $dayEnd = now()->copy()->addDay()->startOfDay();

        $shiftsToday = Shift::query()
            ->with(['user.position', 'department', 'breaks'])
            ->where('branch_id', $branch->id)
            ->where('status', '!=', 'cancelled')
            ->between($dayStart, $dayEnd)
            ->when($actor->role === 'staff', fn ($query) => $query->where('user_id', $actor->id))
            ->orderBy('starts_at')
            ->get();

        $leavesToday = LeaveRequest::query()
            ->with('user')
            ->where('status', 'approved')
            ->whereHas('user', fn ($query) => $query->where('branch_id', $branch->id))
            ->when($actor->role === 'staff', fn ($query) => $query->where('user_id', $actor->id))
            ->whereDate('starts_on', '<=', now()->toDateString())
            ->whereDate('ends_on', '>=', now()->toDateString())
            ->get()
            ->keyBy('user_id');

        $pendingLeave = LeaveRequest::query()
            ->with('user.position')
            ->pending()
            ->when(! $actor->isAdmin(), function ($query) use ($actor) {
                $actor->isManager()
                    ? $query->whereHas('user', fn ($query) => $query->where('branch_id', $actor->branch_id))
                    : $query->where('user_id', $actor->id);
            })
            ->latest()
            ->limit(5)
            ->get();

        $stats = [
            'active_staff' => User::query()
                ->where('branch_id', $branch->id)
                ->active()
                ->count(),
            'shifts_today' => $shiftsToday->count(),
            'pending_leave' => LeaveRequest::query()
                ->pending()
                ->when(! $actor->isAdmin(), function ($query) use ($actor) {
                    $actor->isManager()
                        ? $query->whereHas('user', fn ($query) => $query->where('branch_id', $actor->branch_id))
                        : $query->where('user_id', $actor->id);
                })
                ->count(),
            'standby_today' => StandbyDuty::query()
                ->where('branch_id', $branch->id)
                ->whereDate('duty_date', now()->toDateString())
                ->count(),
        ];

        $coverage = null;
        $coverageDate = now();

        if ($actor->canManage()) {
            $coverageDate = $request->filled('coverage_date')
                ? Carbon::parse($request->string('coverage_date'))
                : now();

            $coverage = app(CoverageService::class)->summary($branch->id, $coverageDate);
        }

        $upcomingShift = null;
        $leaveBalance = null;

        if ($actor->role === 'staff') {
            $upcomingShift = Shift::query()
                ->with('department')
                ->where('user_id', $actor->id)
                ->where('status', '!=', 'cancelled')
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->first();

            $leaveBalance = [
                'allowance' => $actor->leaveAllowance(),
                'used' => $actor->leaveDaysUsed(),
                'pending' => $actor->leaveRequests()->pending()->count(),
            ];
        }

        return view('dashboard', [
            'actor' => $actor,
            'branch' => $branch,
            'branches' => $actor->isAdmin() ? Branch::query()->orderBy('name')->get() : collect(),
            'shiftsToday' => $shiftsToday,
            'leavesToday' => $leavesToday,
            'pendingLeave' => $pendingLeave,
            'stats' => $stats,
            'coverage' => $coverage,
            'coverageDate' => $coverageDate,
            'upcomingShift' => $upcomingShift,
            'leaveBalance' => $leaveBalance,
            'openMin' => $this->minuteOfDay($branch, true),
            'closeMin' => $this->minuteOfDay($branch, false),
            'staffList' => User::query()
                ->where('branch_id', $branch->id)
                ->active()
                ->when($actor->role === 'staff', fn ($query) => $query->whereKey($actor->id))
                ->with('position')
                ->orderBy('name')
                ->get(),
        ]);
    }

    private function minuteOfDay(Branch $branch, bool $open): int
    {
        if ($branch->is_24_hours) {
            return $open ? 0 : 1440;
        }

        $time = substr((string) ($open ? $branch->opens_at : $branch->closes_at), 0, 5);
        [$hours, $minutes] = array_pad(array_map('intval', explode(':', $time)), 2, 0);

        $value = $hours * 60 + $minutes;

        if (! $open && $value <= $this->minuteOfDay($branch, true)) {
            $value += 1440;
        }

        return $value;
    }

    public function selectBranch(Request $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor?->isAdmin(), 403);

        $data = $request->validate([
            'branch' => ['required', 'exists:branches,id'],
        ]);

        $request->session()->put('dashboard_branch', (int) $data['branch']);

        return redirect()->route('dashboard');
    }

    private function resolveBranch(Request $request, User $actor): Branch
    {
        if ($actor->isAdmin()) {
            $id = $request->integer('branch')
                ?: $request->session()->get('dashboard_branch')
                ?: Branch::query()->orderBy('id')->value('id');

            if ($request->filled('branch')) {
                $request->session()->put('dashboard_branch', (int) $id);
            }

            $branch = $id ? Branch::query()->find($id) : null;
        } else {
            $branch = $actor->branch_id ? Branch::query()->find($actor->branch_id) : null;
        }

        abort_if($branch === null, 404);

        return $branch;
    }
}
