{{--
    Shared staff form. Expects: $staff, $actor, $branches, $departments, $positions, $roles.
    Admin gets the full form; managers get a locked-down version.
--}}
@php
    $isEdit = $staff->exists;
    $isAdmin = $actor->isAdmin();
    $action = $isEdit ? route('staff.update', $staff) : route('staff.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-medium">Please fix the following:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <x-input label="Full name" name="name" :value="old('name', $staff->name)" required autofocus
                 :error="$errors->first('name')" />

        <x-input label="Email" name="email" type="email" :value="old('email', $staff->email)" required
                 :error="$errors->first('email')" />

        <x-input label="Password" name="password" type="password"
                 :required="! $isEdit" autocomplete="new-password"
                 :hint="$isEdit ? 'Leave blank to keep the current password.' : 'At least 8 characters.'"
                 :error="$errors->first('password')" />

        <x-input label="Phone" name="phone" :value="old('phone', $staff->phone)"
                 :error="$errors->first('phone')" />

        <x-input label="Employee no." name="employee_no" :value="old('employee_no', $staff->employee_no)"
                 :error="$errors->first('employee_no')" />

        <x-select label="Employment type" name="employment_type" :error="$errors->first('employment_type')">
            @foreach (['full_time' => 'Full time', 'part_time' => 'Part time'] as $value => $label)
                <option value="{{ $value }}" @selected(old('employment_type', $staff->employment_type) === $value)>{{ $label }}</option>
            @endforeach
        </x-select>
    </div>

    @if ($isAdmin)
        <div class="grid gap-4 sm:grid-cols-2">
            <x-select label="Role" name="role" :error="$errors->first('role')">
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected(old('role', $staff->role) === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </x-select>

            <x-select label="Branch" name="branch_id" :error="$errors->first('branch_id')">
                <option value="">— No branch —</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((int) old('branch_id', $staff->branch_id) === $branch->id)>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </x-select>

            <x-select label="Status" name="status" :error="$errors->first('status')">
                @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $staff->status) === $value)>{{ $label }}</option>
                @endforeach
            </x-select>

            <x-input label="Annual leave (days)" name="leave_entitlement_days" type="number" min="0" max="365"
                     :value="old('leave_entitlement_days', $staff->leave_entitlement_days)"
                     hint="Leave blank to use the position default."
                     :error="$errors->first('leave_entitlement_days')" />
        </div>
    @else
        <div class="rounded-md border border-zinc-200 bg-zinc-50 px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">Branch</p>
            <p class="mt-0.5 text-sm text-zinc-900">{{ $branches->first()?->name ?? 'No branch assigned' }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                New staff are created with the <span class="font-medium">staff</span> role in your branch.
            </p>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <x-select label="Department" name="department_id" :error="$errors->first('department_id')">
            <option value="">— None —</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((int) old('department_id', $staff->department_id) === $department->id)>
                    {{ $department->name }}@if ($isAdmin) · {{ $department->branch?->name }} @endif
                </option>
            @endforeach
        </x-select>

        <x-select label="Position" name="position_id" :error="$errors->first('position_id')">
            <option value="">— None —</option>
            @foreach ($positions as $position)
                <option value="{{ $position->id }}" @selected((int) old('position_id', $staff->position_id) === $position->id)>
                    {{ $position->name }}
                </option>
            @endforeach
        </x-select>
    </div>

    <div class="flex items-center gap-2 pt-2">
        <x-button type="submit">{{ $isEdit ? 'Save changes' : 'Add staff' }}</x-button>
        <x-button variant="ghost" :href="route('staff.index')">Cancel</x-button>
    </div>
</form>
