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
        'nurse' => 'border-l-success',
        default => 'border-l-border',
    };
@endphp

<div @class([
    'group rounded-sm border border-l-2 p-2.5 text-xs transition-colors',
    $tone,
    'border-border bg-card' => ! $isCancelled,
    'border-dashed border-border bg-subtle/50' => $isCancelled,
])>
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p @class([
                'font-mono text-[11px] font-medium tabular',
                'text-fg' => ! $isCancelled,
                'text-muted line-through' => $isCancelled,
            ])>
                {{ $start }}–{{ $end }}@if ($shift->isOvernight())<span class="ml-1 text-[9px] uppercase tracking-wide text-amber-700 dark:text-amber-400">+1</span>@endif
            </p>
            <p @class([
                'mt-0.5 truncate text-[13px] font-medium',
                'text-fg' => ! $isCancelled,
                'text-muted line-through' => $isCancelled,
            ])>
                {{ $user?->name ?? 'Unassigned' }}
            </p>
            <p class="truncate font-mono text-[9px] uppercase tracking-[0.1em] text-muted">
                {{ $user?->position?->name ?? 'No position' }}
                @if ($shift->department) / {{ $shift->department->name }} @endif
            </p>

            @if ($isCancelled)
                <p class="mt-1 font-mono text-[9px] uppercase tracking-[0.1em] text-amber-700 dark:text-amber-400">
                    Reassigned{{ $replacement?->replacementUser?->name ? ' → '.$replacement->replacementUser->name : '' }}
                </p>
            @endif

            @if ($hasBreak)
                <p class="mt-1 font-mono text-[9px] text-muted tabular">
                    break {{ $shift->breaks->first()->starts_at->format('H:i') }}–{{ $shift->breaks->first()->ends_at->format('H:i') }}
                </p>
            @endif
        </div>

        @if ($canEdit && ! $isCancelled)
            <div class="flex shrink-0 flex-col items-end gap-0.5 opacity-0 transition group-hover:opacity-100">
                <a href="{{ route('schedule.edit', $shift) }}" class="font-mono text-[9px] uppercase tracking-[0.1em] text-primary hover:underline">Edit</a>
                <a href="{{ route('schedule.reassign', $shift) }}" class="font-mono text-[9px] uppercase tracking-[0.1em] text-accent hover:underline">Reassign</a>
                <form method="POST" action="{{ route('schedule.destroy', $shift) }}"
                      onsubmit="return confirm('Delete this shift?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="font-mono text-[9px] uppercase tracking-[0.1em] text-danger hover:underline">Delete</button>
                </form>
            </div>
        @endif
    </div>
</div>
