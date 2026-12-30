{{--
    Shared standby form. Expects: $duty, $branch, $staff, $departments, $startTime, $endTime.
--}}
@php
    $isEdit = $duty->exists;
    $action = $isEdit ? route('standby.update', $duty) : route('standby.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <input type="hidden" name="branch_id" value="{{ $branch->id }}">
    @if ($returnToSchedule ?? false)
        <input type="hidden" name="return" value="schedule">
    @endif

    @if ($errors->any())
        <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <x-select label="Staff member" name="user_id" :error="$errors->first('user_id')">
            <option value="">— Choose staff —</option>
            @foreach ($staff as $person)
                <option value="{{ $person->id }}" @selected((int) old('user_id', $duty->user_id) === $person->id)>
                    {{ $person->name }}@if ($person->position) · {{ $person->position->name }}@endif
                </option>
            @endforeach
        </x-select>

        <x-select label="Department" name="department_id" :error="$errors->first('department_id')">
            <option value="">— None —</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((int) old('department_id', $duty->department_id) === $department->id)>
                    {{ $department->name }}
                </option>
            @endforeach
        </x-select>

        <x-input label="Date" name="duty_date" type="date" required
                 :value="old('duty_date', optional($duty->duty_date)->toDateString())"
                 :error="$errors->first('duty_date')" />

        <div></div>

        <x-input label="Starts (optional)" name="starts_at" type="time"
                 :value="old('starts_at', $startTime)" :error="$errors->first('starts_at')" />

        <x-input label="Ends (optional)" name="ends_at" type="time"
                 :value="old('ends_at', $endTime)" :error="$errors->first('ends_at')" />
    </div>

    <x-textarea label="Notes">{{ old('notes', $duty->notes) }}</x-textarea>

    <div class="flex items-center gap-2 pt-1">
        <x-button type="submit">{{ $isEdit ? 'Save duty' : 'Add duty' }}</x-button>
        <x-button variant="ghost" :href="($returnToSchedule ?? false)
            ? route('schedule.index', ['week' => optional($duty->duty_date)->toDateString() ?? now()->toDateString(), 'branch' => $branch->id, 'mode' => 'standby'])
            : route('standby.index', ['branch' => $branch->id])">Cancel</x-button>
    </div>
</form>
