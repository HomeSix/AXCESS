<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Department;
use App\Models\StandbyDuty;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StandbyController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();
        $branch = $this->resolveBranch($request, $actor);

        $duties = StandbyDuty::query()
            ->with(['user.position', 'department'])
            ->where('branch_id', $branch->id)
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('duty_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('duty_date', '<=', $request->input('to')))
            ->orderByDesc('duty_date')
            ->paginate(15)
            ->withQueryString();

        return view('standby.index', [
            'actor' => $actor,
            'branch' => $branch,
            'branches' => $actor->isAdmin() ? Branch::query()->orderBy('name')->get() : collect(),
            'duties' => $duties,
            'filters' => $request->only('status', 'from', 'to'),
        ]);
    }

    public function create(Request $request): View
    {
        $actor = $request->user();
        $branch = $this->resolveBranch($request, $actor);

        $date = $request->filled('date')
            ? Carbon::parse($request->string('date'))->toDateString()
            : now()->toDateString();

        return view('standby.create', $this->formData(
            $actor,
            $branch,
            new StandbyDuty(['duty_date' => $date, 'status' => 'scheduled']),
            $request->query('return') === 'schedule',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $data = $this->validated($request, $actor);

        $duty = StandbyDuty::query()->create($data + ['status' => 'scheduled']);

        AuditLog::record('standby.created', $duty, [], $this->auditedFields($duty));

        if ($request->input('return') === 'schedule') {
            return redirect()
                ->route('schedule.index', [
                    'week' => $duty->duty_date->toDateString(),
                    'branch' => $duty->branch_id,
                    'mode' => 'standby',
                ])
                ->with('status', 'Standby duty added.');
        }

        return redirect()
            ->route('standby.index', ['branch' => $duty->branch_id])
            ->with('status', 'Standby duty added.');
    }

    public function edit(Request $request, StandbyDuty $standby): View
    {
        $actor = $request->user();
        $this->authorizeDuty($actor, $standby);

        return view('standby.edit', $this->formData(
            $actor,
            $standby->branch,
            $standby,
            $request->query('return') === 'schedule',
        ));
    }

    public function update(Request $request, StandbyDuty $standby): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeDuty($actor, $standby);

        $data = $this->validated($request, $actor, $standby);

        $old = $this->auditedFields($standby);
        $standby->update($data);

        AuditLog::record('standby.updated', $standby, $old, $this->auditedFields($standby->fresh()));

        if ($request->input('return') === 'schedule') {
            return redirect()
                ->route('schedule.index', [
                    'week' => $standby->duty_date->toDateString(),
                    'branch' => $standby->branch_id,
                    'mode' => 'standby',
                ])
                ->with('status', 'Standby duty updated.');
        }

        return redirect()
            ->route('standby.index', ['branch' => $standby->branch_id])
            ->with('status', 'Standby duty updated.');
    }

    public function destroy(Request $request, StandbyDuty $standby): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeDuty($actor, $standby);

        AuditLog::record('standby.deleted', $standby, $this->auditedFields($standby), []);

        $branchId = $standby->branch_id;
        $standby->delete();

        return redirect()
            ->route('standby.index', ['branch' => $branchId])
            ->with('status', 'Standby duty deleted.');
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

    private function authorizeDuty(User $actor, StandbyDuty $duty): void
    {
        if (! $actor->managesBranch($duty->branch_id)) {
            abort(403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $actor, Branch $branch, StandbyDuty $duty, bool $returnToSchedule = false): array
    {
        return [
            'actor' => $actor,
            'branch' => $branch,
            'duty' => $duty,
            'returnToSchedule' => $returnToSchedule,
            'staff' => User::query()
                ->where('branch_id', $branch->id)
                ->active()
                ->orderBy('name')
                ->get(),
            'departments' => $branch->departments()->orderBy('name')->get(),
            'startTime' => optional($duty->starts_at)->format('H:i'),
            'endTime' => optional($duty->ends_at)->format('H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, User $actor, ?StandbyDuty $duty = null): array
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'user_id' => ['required', 'exists:users,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'duty_date' => ['required', 'date'],
            'starts_at' => ['nullable', 'date_format:H:i', 'required_with:ends_at'],
            'ends_at' => ['nullable', 'date_format:H:i', 'required_with:starts_at'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $branchId = (int) $data['branch_id'];

        if (! $actor->managesBranch($branchId)) {
            abort(403);
        }

        $staff = User::query()->find($data['user_id']);

        if ((int) $staff->branch_id !== $branchId) {
            throw ValidationException::withMessages([
                'user_id' => 'That staff member belongs to a different branch.',
            ]);
        }

        $departmentId = $data['department_id'] ?? null;

        if ($departmentId !== null) {
            $department = Department::query()->find($departmentId);

            if ($department === null || (int) $department->branch_id !== $branchId) {
                throw ValidationException::withMessages([
                    'department_id' => 'That department belongs to a different branch.',
                ]);
            }
        }

        $startsAt = null;
        $endsAt = null;

        if (($data['starts_at'] ?? null) !== null) {
            $startsAt = Carbon::parse($data['duty_date'].' '.$data['starts_at']);
            $endsAt = Carbon::parse($data['duty_date'].' '.$data['ends_at']);

            if ($endsAt->lessThanOrEqualTo($startsAt)) {
                throw ValidationException::withMessages([
                    'ends_at' => 'The end time must be after the start time.',
                ]);
            }
        }

        return [
            'branch_id' => $branchId,
            'user_id' => (int) $data['user_id'],
            'department_id' => $departmentId,
            'duty_date' => $data['duty_date'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function auditedFields(StandbyDuty $duty): array
    {
        return [
            'user_id' => $duty->user_id,
            'branch_id' => $duty->branch_id,
            'department_id' => $duty->department_id,
            'duty_date' => optional($duty->duty_date)->toDateString(),
            'starts_at' => optional($duty->starts_at)?->toDateTimeString(),
            'ends_at' => optional($duty->ends_at)?->toDateTimeString(),
            'status' => $duty->status,
        ];
    }
}
