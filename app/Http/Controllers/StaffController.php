<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffController extends Controller
{
    private const EMPLOYMENT_TYPES = ['full_time', 'part_time'];

    public function index(Request $request): View
    {
        $actor = $request->user();

        $staff = User::query()
            ->with(['branch', 'department', 'position'])
            ->when(! $actor->isAdmin(), fn ($query) => $query->where('branch_id', $actor->branch_id))
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search')->trim().'%';

                $query->where(function ($query) use ($term) {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('employee_no', 'like', $term);
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->input('role')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($actor->isAdmin() && $request->filled('branch'), fn ($query) => $query->where('branch_id', $request->integer('branch')))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('staff.index', [
            'staff' => $staff,
            'branches' => $actor->isAdmin() ? Branch::query()->orderBy('name')->get() : collect(),
            'filters' => $request->only('search', 'role', 'status', 'branch'),
        ]);
    }

    public function create(Request $request): View
    {
        $actor = $request->user();

        return view('staff.create', [
            'staff' => new User(['status' => 'active', 'employment_type' => 'full_time']),
            'actor' => $actor,
            'branches' => $this->branchesFor($actor),
            'departments' => $this->departmentsFor($actor),
            'positions' => Position::query()->orderBy('name')->get(),
            'roles' => $actor->isAdmin() ? ['staff', 'manager', 'admin'] : ['staff'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();

        $data = $this->validated($request, $actor);

        $staff = User::query()->create($data);

        AuditLog::record('staff.created', $staff, [], $staff->only($this->auditedFields()));

        return redirect()
            ->route('staff.index')
            ->with('status', "{$staff->name} added to the directory.");
    }

    public function edit(Request $request, User $staff): View
    {
        $actor = $request->user();

        $this->authorizeTarget($actor, $staff);

        return view('staff.edit', [
            'staff' => $staff,
            'actor' => $actor,
            'branches' => $this->branchesFor($actor),
            'departments' => $this->departmentsFor($actor),
            'positions' => Position::query()->orderBy('name')->get(),
            'roles' => $actor->isAdmin() ? ['staff', 'manager', 'admin'] : ['staff'],
        ]);
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();

        $this->authorizeTarget($actor, $staff);

        $data = $this->validated($request, $actor, $staff);

        $old = $staff->only($this->auditedFields());

        $staff->update($data);

        AuditLog::record('staff.updated', $staff, $old, $staff->only($this->auditedFields()));

        return redirect()
            ->route('staff.index')
            ->with('status', "{$staff->name} updated.");
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();

        $this->authorizeTarget($actor, $staff);

        if ($actor->is($staff)) {
            throw ValidationException::withMessages([
                'staff' => 'You cannot delete your own account.',
            ]);
        }

        $name = $staff->name;

        AuditLog::record('staff.deleted', $staff, $staff->only($this->auditedFields()), []);

        $staff->delete();

        return redirect()
            ->route('staff.index')
            ->with('status', "{$name} removed from the directory.");
    }

    /**
     * Admin: any user. Manager: only a `staff` member of their own branch.
     */
    private function authorizeTarget(User $actor, User $target): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        if ($actor->isManager()
            && $target->role === 'staff'
            && (int) $target->branch_id === (int) $actor->branch_id) {
            return;
        }

        abort(403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, User $actor, ?User $staff = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($staff?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'employee_no' => [
                'nullable', 'string', 'max:50',
                Rule::unique('users', 'employee_no')->ignore($staff?->id),
            ],
            'employment_type' => ['required', Rule::in(self::EMPLOYMENT_TYPES)],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
        ];

        if ($staff === null) {
            $rules['password'] = ['required', 'string', 'min:8'];
        } else {
            $rules['password'] = ['nullable', 'string', 'min:8'];
        }

        if ($actor->isAdmin()) {
            $rules['role'] = ['required', Rule::in(['staff', 'manager', 'admin'])];
            $rules['branch_id'] = ['nullable', 'exists:branches,id'];
            $rules['status'] = ['required', Rule::in(['active', 'inactive'])];
            $rules['leave_entitlement_days'] = ['nullable', 'integer', 'min:0', 'max:365'];
        }

        $data = $request->validate($rules);

        // Managers may only create/edit `staff` inside their own branch.
        if (! $actor->isAdmin()) {
            $data['role'] = 'staff';
            $data['branch_id'] = $actor->branch_id;
            $data['status'] = $staff?->status ?? 'active';
        }

        $data['branch_id'] = $data['branch_id'] ?? null;

        if ($data['branch_id'] === null && ! $actor->isAdmin()) {
            $data['branch_id'] = $actor->branch_id;
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $this->assertDepartmentBelongsToBranch($data);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertDepartmentBelongsToBranch(array $data): void
    {
        $departmentId = $data['department_id'] ?? null;
        $branchId = $data['branch_id'] ?? null;

        if ($departmentId === null) {
            return;
        }

        $department = Department::query()->find($departmentId);

        if ($department === null) {
            return;
        }

        if ($branchId === null) {
            throw ValidationException::withMessages([
                'branch_id' => 'Choose a branch before choosing a department.',
            ]);
        }

        if ((int) $department->branch_id !== (int) $branchId) {
            throw ValidationException::withMessages([
                'department_id' => 'That department belongs to a different branch.',
            ]);
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, Branch>
     */
    private function branchesFor(User $actor)
    {
        return $actor->isAdmin()
            ? Branch::query()->orderBy('name')->get()
            : Branch::query()->whereKey($actor->branch_id)->get();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Department>
     */
    private function departmentsFor(User $actor)
    {
        return Department::query()
            ->when(! $actor->isAdmin(), fn ($query) => $query->where('branch_id', $actor->branch_id))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return list<string>
     */
    private function auditedFields(): array
    {
        return ['name', 'email', 'role', 'branch_id', 'department_id', 'position_id',
            'phone', 'employee_no', 'employment_type', 'status', 'leave_entitlement_days'];
    }
}
