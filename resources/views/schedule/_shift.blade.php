{{-- One shift card. Expects: $shift, $canEdit. --}}
@php
    $user = $shift->user;
    $start = $shift->starts_at->format('H:i');
    $end = $shift->ends_at->format('H:i');
    $hasBreak = $shift->breaks->isNotEmpty();
    $isCancelled = $shift->status === 'cancelled';
    $replacement = $shift->replacements->first();

    $tone = match ($user?->position?->slug) {
        'doctor' => 'border-l-accent',
        'nurse' => 'border-l-primary',
        default => 'border-l-border',
    };
@endphp

<div @class([
    'group rounded-md border border-l-[3px] p-2.5 text-xs shadow-sm transition',
    $tone,
    'border-border bg-card hover:shadow-lift' => ! $isCancelled,
    'border-dashed border-border bg-subtle/60 opacity-70' => $isCancelled,
])>
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p @class([
                'font-semibold',
                'text-fg' => ! $isCancelled,
                'text-muted line-through' => $isCancelled,
            ])>
                {{ $start }}–{{ $end }}@if ($shift->isOvernight())<span class="ml-0.5 font-medium text-amber-600 dark:text-amber-300">+1</span>@endif
            </p>
            <p class="truncate {{ $isCancelled ? 'text-muted line-through' : 'text-fg-soft' }}">
                {{ $user?->name ?? 'Unassigned' }}
            </p>
            <p class="truncate text-[11px] text-muted">
                {{ $user?->position?->name ?? 'No position' }}
                @if ($shift->department) · {{ $shift->department->name }} @endif
            </p>

            @if ($isCancelled)
                <p class="mt-1 inline-flex rounded-full bg-amber-500/12 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:text-amber-300">
                    Reassigned{{ $replacement?->replacementUser?->name ? ' → '.$replacement->replacementUser->name : '' }}
                </p>
            @endif

            @if ($hasBreak)
                <p class="mt-1 text-[11px] text-muted">
                    Break {{ $shift->breaks->first()->starts_at->format('H:i') }}–{{ $shift->breaks->first()->ends_at->format('H:i') }}
                </p>
            @endif
        </div>

        @if ($canEdit && ! $isCancelled)
            <div class="flex shrink-0 flex-col items-end gap-1 opacity-0 transition group-hover:opacity-100">
                <a href="{{ route('schedule.edit', $shift) }}" class="text-[11px] font-semibold text-primary hover:underline">Edit</a>
                <a href="{{ route('schedule.reassign', $shift) }}" class="text-[11px] font-semibold text-accent hover:underline">Reassign</a>
                <form method="POST" action="{{ route('schedule.destroy', $shift) }}"
                      onsubmit="return confirm('Delete this shift?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-[11px] font-semibold text-danger hover:underline">Delete</button>
                </form>
            </div>
        @endif
    </div>
</div>
