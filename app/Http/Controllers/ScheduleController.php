<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Department;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\StandbyDuty;
use App\Models\User;
use App\Services\CoverageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    private const VIEWS = ['week', 'month'];

    public function index(Request $request): View
    {
        $actor = $request->user();
        $branch = $this->resolveBranch($request, $actor);
        $view = $this->resolveView($request, $actor, $branch);
        $mode = $request->input('mode') === 'standby' ? 'standby' : 'schedule';

        if ($view === 'month') {
            $month = $request->filled('month')
                ? Carbon::createFromFormat('Y-m-d', $request->string('month')->toString().'-01')->startOfMonth()
                : now()->startOfMonth();

            $rangeStart = $month->copy()->startOfMonth();
            $rangeEnd = $month->copy()->addMonth()->startOfMonth();
            $gridStart = $rangeStart->copy()->startOfWeek();
            $gridEnd = $rangeEnd->copy()->subDay()->endOfWeek();
        } else {
            $week = $request->filled('week')
                ? Carbon::parse($request->string('week'))->startOfWeek()
                : now()->startOfWeek();

            $rangeStart = $week->copy();
            $rangeEnd = $week->copy()->addWeek();
            $gridStart = $rangeStart->copy();
            $gridEnd = $rangeEnd->copy()->subDay();
        }

        $shifts = Shift::query()
            ->with(['user.position', 'department', 'breaks', 'replacements.replacementUser'])
            ->where('branch_id', $branch->id)
            ->when($actor->role === 'staff', fn ($query) => $query->where('user_id', $actor->id))
            ->between($rangeStart, $rangeEnd)
            ->orderBy('starts_at')
            ->get();

        $shiftsByDay = $shifts->groupBy(fn (Shift $shift) => $shift->starts_at->toDateString());

        $leaves = LeaveRequest::query()
            ->with('user.position')
            ->where('status', 'approved')
            ->whereHas('user', fn ($query) => $query->where('branch_id', $branch->id))
            ->when($actor->role === 'staff', fn ($query) => $query->where('user_id', $actor->id))
            ->whereDate('starts_on', '<=', $gridEnd->toDateString())
            ->whereDate('ends_on', '>=', $gridStart->toDateString())
            ->get();

        $leavesByCell = collect();
        $leavesByDay = collect();

        foreach ($leaves as $leave) {
            $cursor = $leave->starts_on->copy()->startOfDay();
            $first = $gridStart->copy()->startOfDay();
            $last = $leave->ends_on->copy()->startOfDay();
            $final = $gridEnd->copy()->startOfDay();

            if ($cursor->lessThan($first)) {
                $cursor = $first->copy();
            }

            if ($last->greaterThan($final)) {
                $last = $final->copy();
            }

            while ($cursor->lessThanOrEqualTo($last)) {
                $date = $cursor->toDateString();
                $leavesByCell->put($leave->user_id.'|'.$date, $leave);
                $leavesByDay->put($date, $leavesByDay->get($date, collect())->push($leave));
                $cursor->addDay();
            }
        }

        // Cancelled leave shifts with no replacement yet still need someone assigned.
        $coverNeeded = $shifts->filter(function (Shift $shift) use ($leaves) {
            if ($shift->status !== 'cancelled' || $shift->replacements->isNotEmpty()) {
                return false;
            }

            return $leaves->contains(fn (LeaveRequest $leave) => (int) $leave->user_id === (int) $shift->user_id
                && $leave->starts_on->toDateString() <= $shift->ends_at->toDateString()
                && $leave->ends_on->toDateString() >= $shift->starts_at->toDateString());
        })->values();

        $days = [];
        $staffList = collect();
        $roster = collect();

        if ($view === 'week') {
            for ($day = $gridStart->copy(); $day->lessThanOrEqualTo($gridEnd); $day->addDay()) {
                $days[] = $day->copy();
            }

            $staffList = User::query()
                ->where('branch_id', $branch->id)
                ->active()
                ->when($actor->role === 'staff', fn ($query) => $query->whereKey($actor->id))
                ->with('position')
                ->orderBy('name')
                ->get();

            $roster = $shifts->groupBy(
                fn (Shift $shift) => $shift->user_id.'|'.$shift->starts_at->toDateString()
            );
        }

        $standby = StandbyDuty::query()
            ->with(['user.position', 'department'])
            ->where('branch_id', $branch->id)
            ->when($actor->role === 'staff', fn ($query) => $query->where('user_id', $actor->id))
            ->whereDate('duty_date', '>=', $gridStart->toDateString())
            ->whereDate('duty_date', '<=', $gridEnd->toDateString())
            ->orderBy('duty_date')
            ->get();

        $standbyByDay = $standby->groupBy(fn (StandbyDuty $duty) => $duty->duty_date->toDateString());

        return view('schedule.index', [
            'actor' => $actor,
            'branch' => $branch,
            'branches' => $actor->isAdmin() ? Branch::query()->orderBy('name')->get() : collect(),
            'view' => $view,
            'mode' => $mode,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'gridStart' => $gridStart,
            'gridEnd' => $gridEnd,
            'shifts' => $shifts,
            'shiftsByDay' => $shiftsByDay,
            'leaves' => $leaves,
            'leavesByCell' => $leavesByCell,
            'leavesByDay' => $leavesByDay,
            'coverNeeded' => $coverNeeded,
            'days' => $days,
            'staffList' => $staffList,
            'roster' => $roster,
            'standby' => $standby,
            'standbyByDay' => $standbyByDay,
            'inlineStandby' => $actor->role === 'staff' && $mode === 'schedule',
            'canEdit' => $actor->canManage() && $actor->managesBranch($branch->id),
        ]);
    }

    public function create(Request $request): View
    {
        $actor = $request->user();
        $branch = $this->resolveBranch($request, $actor);

        $shift = new Shift([
            'starts_at' => now()->setTime(8, 0),
            'ends_at' => now()->setTime(18, 0),
            'user_id' => $request->integer('user_id') ?: null,
        ]);

        return view('schedule.create', $this->formData(
            $actor,
            $branch,
            $shift,
            $request->input('date', now()->toDateString()),
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $data = $this->validated($request, $actor);

        $shift = DB::transaction(function () use ($data, $actor) {
            // Serialise assignments for this staff member so two concurrent requests
            // cannot both pass the overlap check.
            User::query()->whereKey($data['user_id'])->lockForUpdate()->first();

            $this->guardShift([
                'user_id' => $data['user_id'],
                'branch_id' => $data['branch_id'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
            ]);

            $shift = Shift::query()->create([
                'user_id' => $data['user_id'],
                'branch_id' => $data['branch_id'],
                'department_id' => $data['department_id'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'notes' => $data['notes'],
                'created_by' => $actor->id,
            ]);

            if ($data['break'] !== null) {
                $shift->breaks()->create($data['break']);
            }

            AuditLog::record('shift.created', $shift, [], $this->auditedFields($shift));

            return $shift;
        });

        return redirect()
            ->route('schedule.index', [
                'week' => $shift->starts_at->toDateString(),
                'branch' => $shift->branch_id,
            ])
            ->with('status', 'Shift scheduled.');
    }

    public function edit(Request $request, Shift $shift): View
    {
        $actor = $request->user();

        $this->authorizeShift($actor, $shift);

        return view('schedule.edit', $this->formData(
            $actor,
            $shift->branch,
            $shift->load('breaks'),
            $shift->starts_at->toDateString(),
        ));
    }

    public function update(Request $request, Shift $shift): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeShift($actor, $shift);

        $data = $this->validated($request, $actor, $shift);

        DB::transaction(function () use ($shift, $data): void {
            User::query()->whereKey($data['user_id'])->lockForUpdate()->first();

            $this->guardShift([
                'user_id' => $data['user_id'],
                'branch_id' => $data['branch_id'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
            ], $shift->id);

            $old = $this->auditedFields($shift);

            $shift->update([
                'user_id' => $data['user_id'],
                'branch_id' => $data['branch_id'],
                'department_id' => $data['department_id'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'notes' => $data['notes'],
            ]);

            $shift->breaks()->delete();

            if ($data['break'] !== null) {
                $shift->breaks()->create($data['break']);
            }

            $shift->refresh()->load('breaks');

            AuditLog::record('shift.updated', $shift, $old, $this->auditedFields($shift));
        });

        return redirect()
            ->route('schedule.index', [
                'week' => $shift->starts_at->toDateString(),
                'branch' => $shift->branch_id,
            ])
            ->with('status', 'Shift updated.');
    }

    public function destroy(Request $request, Shift $shift): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeShift($actor, $shift);

        $old = $this->auditedFields($shift);
        $week = $shift->starts_at->toDateString();
        $branchId = $shift->branch_id;

        AuditLog::record('shift.deleted', $shift, $old, []);

        $shift->delete();

        return redirect()
            ->route('schedule.index', ['week' => $week, 'branch' => $branchId])
            ->with('status', 'Shift deleted.');
    }

    public function reassignForm(Request $request, Shift $shift): View
    {
        $actor = $request->user();
        $this->authorizeShift($actor, $shift);

        abort_unless($this->canReassign($shift), 404);

        return view('schedule.reassign', [
            'shift' => $shift->load('user.position', 'breaks'),
            'branch' => $shift->branch,
            'candidates' => User::query()
                ->where('branch_id', $shift->branch_id)
                ->whereKeyNot($shift->user_id)
                ->whereNotIn('id', LeaveRequest::query()
                    ->where('status', 'approved')
                    ->whereDate('starts_on', '<=', $shift->ends_at->toDateString())
                    ->whereDate('ends_on', '>=', $shift->starts_at->toDateString())
                    ->pluck('user_id'))
                ->active()
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Hand a shift to a replacement: the original shift is cancelled, a real shift is
     * created for the replacement so coverage stays correct, and a replacement record
     * links the two.
     */
    public function reassign(Request $request, Shift $shift): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeShift($actor, $shift);

        abort_unless($this->canReassign($shift), 404);

        $data = $request->validate([
            'replacement_user_id' => ['required', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $replacement = User::query()->findOrFail($data['replacement_user_id']);

        if ((int) $replacement->branch_id !== (int) $shift->branch_id) {
            throw ValidationException::withMessages([
                'replacement_user_id' => 'That staff member belongs to a different branch.',
            ]);
        }

        if ($replacement->is($shift->user)) {
            throw ValidationException::withMessages([
                'replacement_user_id' => 'Choose someone other than the absent staff member.',
            ]);
        }

        if ($replacement->status !== 'active') {
            throw ValidationException::withMessages([
                'replacement_user_id' => 'That staff member is inactive.',
            ]);
        }

        $onLeave = LeaveRequest::query()
            ->where('user_id', $replacement->id)
            ->where('status', 'approved')
            ->whereDate('starts_on', '<=', $shift->ends_at->toDateString())
            ->whereDate('ends_on', '>=', $shift->starts_at->toDateString())
            ->exists();

        if ($onLeave) {
            throw ValidationException::withMessages([
                'replacement_user_id' => 'That staff member is on approved leave on that date.',
            ]);
        }

        DB::transaction(function () use ($shift, $replacement, $actor, $data): void {
            User::query()->whereKey($replacement->id)->lockForUpdate()->first();

            $errors = app(CoverageService::class)->validateAssignment([
                'user_id' => $replacement->id,
                'branch_id' => $shift->branch_id,
                'starts_at' => $shift->starts_at,
                'ends_at' => $shift->ends_at,
            ]);

            if ($errors !== []) {
                throw ValidationException::withMessages([
                    'replacement_user_id' => implode(' ', $errors),
                ]);
            }

            $newShift = Shift::query()->create([
                'user_id' => $replacement->id,
                'branch_id' => $shift->branch_id,
                'department_id' => $shift->department_id,
                'shift_template_id' => $shift->shift_template_id,
                'starts_at' => $shift->starts_at,
                'ends_at' => $shift->ends_at,
                'status' => 'scheduled',
                'notes' => 'Covering for '.$shift->user->name,
                'created_by' => $actor->id,
            ]);

            foreach ($shift->breaks()->get() as $break) {
                $newShift->breaks()->create([
                    'starts_at' => $break->starts_at,
                    'ends_at' => $break->ends_at,
                    'type' => $break->type,
                    'notes' => $break->notes,
                ]);
            }

            $shift->update(['status' => 'cancelled']);

            $record = $shift->replacements()->create([
                'absent_user_id' => $shift->user_id,
                'replacement_user_id' => $replacement->id,
                'reason' => $data['reason'] ?? null,
                'created_by' => $actor->id,
            ]);

            AuditLog::record('shift.reassigned', $shift, ['status' => 'scheduled'], ['status' => 'cancelled']);
            AuditLog::record('replacement.created', $record, [], [
                'original_shift_id' => $shift->id,
                'absent_user_id' => $shift->user_id,
                'replacement_user_id' => $replacement->id,
                'new_shift_id' => $newShift->id,
            ]);
        });

        return redirect()
            ->route('schedule.index', ['week' => $shift->starts_at->toDateString(), 'branch' => $shift->branch_id])
            ->with('status', 'Shift reassigned to '.$replacement->name.'.');
    }

    /**
     * Resolve which branch the schedule is showing.
     */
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
     * Managers/admins set the branch default. Staff can only change their own view.
     */
    private function resolveView(Request $request, User $actor, Branch $branch): string
    {
        $requested = $request->input('view');
        $actsForBranch = $actor->canManage() && $actor->managesBranch($branch->id);

        if (is_string($requested) && in_array($requested, self::VIEWS, true)) {
            if ($actsForBranch) {
                if ($branch->schedule_view !== $requested) {
                    $branch->update(['schedule_view' => $requested]);
                }
            } else {
                session(['schedule_view' => $requested]);
            }

            return $requested;
        }

        if (! $actsForBranch) {
            return session('schedule_view', $branch->schedule_view);
        }

        return $branch->schedule_view;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $actor, Branch $branch, Shift $shift, string $date): array
    {
        return [
            'actor' => $actor,
            'branch' => $branch,
            'shift' => $shift,
            'date' => $date,
            'staff' => User::query()
                ->where('branch_id', $branch->id)
                ->active()
                ->orderBy('name')
                ->get(),
            'departments' => $branch->departments()->orderBy('name')->get(),
            'templates' => $branch->shiftTemplates()->where('is_active', true)->orderBy('name')->get(),
            'startTime' => optional($shift->starts_at)->format('H:i') ?? '08:00',
            'endTime' => optional($shift->ends_at)->format('H:i') ?? '18:00',
            'breakStart' => $shift->relationLoaded('breaks') ? optional($shift->breaks->first())->starts_at?->format('H:i') : null,
            'breakEnd' => $shift->relationLoaded('breaks') ? optional($shift->breaks->first())->ends_at?->format('H:i') : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, User $actor, ?Shift $shift = null): array
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'branch_id' => ['required', 'exists:branches,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_start' => ['nullable', 'date_format:H:i', 'required_with:break_end'],
            'break_end' => ['nullable', 'date_format:H:i', 'required_with:break_start'],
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

        $start = Carbon::parse($data['date'].' '.$data['start_time']);
        $end = Carbon::parse($data['date'].' '.$data['end_time']);

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        $break = null;

        if (($data['break_start'] ?? null) !== null) {
            // Anchor the break on the shift's start date, then slide it forward when it
            // belongs to the post-midnight part of an overnight shift.
            $breakStart = Carbon::parse($start->toDateString().' '.$data['break_start']);
            $breakEnd = Carbon::parse($start->toDateString().' '.$data['break_end']);

            if ($breakEnd->lessThanOrEqualTo($breakStart)) {
                $breakEnd->addDay();
            }

            if ($breakStart->lessThan($start)) {
                $breakStart->addDay();
                $breakEnd->addDay();
            }

            if ($breakStart->lessThan($start) || $breakEnd->greaterThan($end)) {
                throw ValidationException::withMessages([
                    'break_start' => 'The break must sit inside the shift.',
                ]);
            }

            $break = [
                'starts_at' => $breakStart,
                'ends_at' => $breakEnd,
                'type' => 'rest',
            ];
        }

        return [            'user_id' => (int) $data['user_id'],
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'starts_at' => $start,
            'ends_at' => $end,
            'notes' => $data['notes'] ?? null,
            'break' => $break,
        ];
    }

    /**
     * Length, overlap and approved-leave checks. Runs after structure checks pass.
     *
     * @param  array{user_id: int|string, branch_id: int|string, starts_at: \DateTimeInterface|string, ends_at: \DateTimeInterface|string}  $data
     */
    private function guardShift(array $data, ?int $ignoreShiftId = null): void
    {
        $errors = app(CoverageService::class)->validateShift($data, $ignoreShiftId);

        if ($errors !== []) {
            throw ValidationException::withMessages(['shift' => $errors]);
        }

        $start = Carbon::parse($data['starts_at']);
        $end = Carbon::parse($data['ends_at']);

        $onLeave = LeaveRequest::query()
            ->where('user_id', $data['user_id'])
            ->where('status', 'approved')
            ->whereDate('starts_on', '<=', $end->toDateString())
            ->whereDate('ends_on', '>=', $start->toDateString())
            ->exists();

        if ($onLeave) {
            throw ValidationException::withMessages([
                'shift' => 'This staff member is on approved leave on that date.',
            ]);
        }
    }

    private function authorizeShift(User $actor, Shift $shift): void
    {
        if (! $actor->managesBranch($shift->branch_id)) {
            abort(403);
        }
    }

    /**
     * A live shift can be reassigned; so can a shift cancelled by approved leave
     * until a replacement has been found for it.
     */
    private function canReassign(Shift $shift): bool
    {
        if ($shift->status !== 'cancelled') {
            return true;
        }

        if ($shift->replacements()->exists()) {
            return false;
        }

        return LeaveRequest::query()
            ->where('user_id', $shift->user_id)
            ->where('status', 'approved')
            ->whereDate('starts_on', '<=', $shift->starts_at->toDateString())
            ->whereDate('ends_on', '>=', $shift->starts_at->toDateString())
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    private function auditedFields(Shift $shift): array
    {
        return [
            'user_id' => $shift->user_id,
            'branch_id' => $shift->branch_id,
            'department_id' => $shift->department_id,
            'starts_at' => optional($shift->starts_at)->toDateTimeString(),
            'ends_at' => optional($shift->ends_at)->toDateTimeString(),
            'notes' => $shift->notes,
        ];
    }
}
