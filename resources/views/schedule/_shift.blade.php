{{-- One shift card. Expects: $shift, $canEdit. --}}
@php
    $user = $shift->user;
    $start = $shift->starts_at->format('H:i');
    $end = $shift->ends_at->format('H:i');
    $hasBreak = $shift->breaks->isNotEmpty();
@endphp

<div class="group rounded-md border border-zinc-200 bg-white p-2 text-xs shadow-sm transition hover:border-zinc-300">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-semibold text-zinc-900">
                {{ $start }}–{{ $end }}@if ($shift->isOvernight())<span class="ml-0.5 font-normal text-amber-600">+1</span>@endif
            </p>
            <p class="truncate text-zinc-700">{{ $user?->name ?? 'Unassigned' }}</p>
            <p class="truncate text-[11px] text-zinc-500">
                {{ $user?->position?->name ?? 'No position' }}
                @if ($shift->department) · {{ $shift->department->name }} @endif
            </p>
            @if ($hasBreak)
                <p class="mt-0.5 text-[11px] text-zinc-400">
                    Break {{ $shift->breaks->first()->starts_at->format('H:i') }}–{{ $shift->breaks->first()->ends_at->format('H:i') }}
                </p>
            @endif
        </div>

        @if ($canEdit)
            <div class="flex shrink-0 flex-col items-end gap-1 opacity-0 transition group-hover:opacity-100">
                <a href="{{ route('schedule.edit', $shift) }}" class="text-[11px] font-medium text-primary hover:underline">Edit</a>
                <form method="POST" action="{{ route('schedule.destroy', $shift) }}"
                      onsubmit="return confirm('Delete this shift?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-[11px] font-medium text-red-600 hover:underline">Delete</button>
                </form>
            </div>
        @endif
    </div>
</div>
