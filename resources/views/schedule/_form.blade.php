{{--
    Shared shift form. Expects: $shift, $actor, $branch, $staff, $departments,
    $templates, $date, $startTime, $endTime, $breakStart, $breakEnd.
--}}
@php
    $isEdit = $shift->exists;
    $action = $isEdit ? route('schedule.update', $shift) : route('schedule.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-4"
      x-data="{
          start: '{{ old('start_time', $startTime) }}',
          end: '{{ old('end_time', $endTime) }}',
          applyTemplate(event) {
              const option = event.target.selectedOptions[0];
              if (! option || ! option.dataset.start) return;
              this.start = option.dataset.start;
              this.end = option.dataset.end;
          },
      }">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <input type="hidden" name="branch_id" value="{{ $branch->id }}">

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

    @if ($templates->isNotEmpty() && ! $isEdit)
        <x-select label="Start from a template" @change="applyTemplate($event)">
            <option value="">— Custom times —</option>
            @foreach ($templates as $template)
                <option value="{{ $template->id }}"
                        data-start="{{ substr((string) $template->start_time, 0, 5) }}"
                        data-end="{{ substr((string) $template->end_time, 0, 5) }}">
                    {{ $template->name }} ({{ substr((string) $template->start_time, 0, 5) }}–{{ substr((string) $template->end_time, 0, 5) }})
                </option>
            @endforeach
        </x-select>
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <x-select label="Staff member" name="user_id" :error="$errors->first('user_id')">
            <option value="">— Choose staff —</option>
            @foreach ($staff as $person)
                <option value="{{ $person->id }}" @selected((int) old('user_id', $shift->user_id) === $person->id)>
                    {{ $person->name }}@if ($person->position) · {{ $person->position->name }}@endif
                </option>
            @endforeach
        </x-select>

        <x-select label="Department" name="department_id" :error="$errors->first('department_id')">
            <option value="">— None —</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((int) old('department_id', $shift->department_id) === $department->id)>
                    {{ $department->name }}
                </option>
            @endforeach
        </x-select>

        <x-input label="Date" name="date" type="date" :value="old('date', $date)" required
                 :error="$errors->first('date')" />

        <div></div>

        <div>
            <label for="start_time" class="mb-1.5 block text-sm font-medium text-zinc-900">Starts</label>
            <input type="time" name="start_time" id="start_time" x-model="start" required
                   class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            @error('start_time')<p class="mt-1 text-sm text-destructive">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="end_time" class="mb-1.5 block text-sm font-medium text-zinc-900">Ends</label>
            <input type="time" name="end_time" id="end_time" x-model="end" required
                   class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            @error('end_time')<p class="mt-1 text-sm text-destructive">{{ $message }}</p>@enderror
            <p x-show="end && start && end <= start" x-cloak class="mt-1 text-xs text-amber-600">
                Ends after midnight (next day).
            </p>
        </div>
    </div>

    <div class="rounded-md border border-zinc-200 bg-zinc-50 p-4">
        <p class="text-sm font-medium text-zinc-900">Break <span class="font-normal text-zinc-500">(optional)</span></p>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <x-input label="Break starts" name="break_start" type="time"
                     :value="old('break_start', $breakStart)" :error="$errors->first('break_start')" />
            <x-input label="Break ends" name="break_end" type="time"
                     :value="old('break_end', $breakEnd)" :error="$errors->first('break_end')" />
        </div>
    </div>

    <div>
        <label for="notes" class="mb-1.5 block text-sm font-medium text-zinc-900">Notes</label>
        <textarea name="notes" id="notes" rows="2"
                  class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ old('notes', $shift->notes) }}</textarea>
        @error('notes')<p class="mt-1 text-sm text-destructive">{{ $message }}</p>@enderror
    </div>

    <div class="flex items-center gap-2 pt-1">
        <x-button type="submit">{{ $isEdit ? 'Save shift' : 'Schedule shift' }}</x-button>
        <x-button variant="ghost" :href="route('schedule.index')">Cancel</x-button>
    </div>
</form>
