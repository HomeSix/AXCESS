<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\StandbyDuty;
use App\Models\User;
use App\Services\CoverageService;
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
            'pendingLeave' => $pendingLeave,
            'stats' => $stats,
            'coverage' => $coverage,
            'coverageDate' => $coverageDate,
            'upcomingShift' => $upcomingShift,
            'leaveBalance' => $leaveBalance,
        ]);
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
}
