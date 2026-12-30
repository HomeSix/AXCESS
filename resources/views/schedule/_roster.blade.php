{{--
    Week roster: one row per staff member, one column per day.
    Expects: $days, $staffList, $roster, $canEdit, $branch.
--}}
<div class="overflow-x-auto border border-border">
    <div class="min-w-[920px]">
        {{-- Header --}}
        <div class="grid border-b border-border bg-subtle/40"
             style="grid-template-columns: 13rem repeat({{ count($days) }}, minmax(0, 1fr));">
            <div class="px-3 py-2">
                <p class="font-mono text-[9px] font-medium uppercase tracking-[0.18em] text-muted">Staff</p>
            </div>

            @foreach ($days as $day)
                <div @class([
                    'border-l border-border px-2 py-2',
                    'bg-primary/5' => $day->isToday(),
                    'opacity-60' => $day->isWeekend() && ! $day->isToday(),
                ])>
                    <p class="font-mono text-[9px] uppercase tracking-[0.18em] {{ $day->isToday() ? 'text-primary' : 'text-muted' }}">
                        {{ $day->format('D') }}
                    </p>
                    <p class="font-display text-[17px] font-semibold leading-tight tabular {{ $day->isToday() ? 'text-primary' : 'text-fg' }}">
                        {{ $day->format('j M') }}
                    </p>
                </div>
            @endforeach
        </div>

        {{-- Rows --}}
        @forelse ($staffList as $person)
            <div class="grid border-b border-border last:border-b-0"
                 style="grid-template-columns: 13rem repeat({{ count($days) }}, minmax(0, 1fr));">
                <div class="flex items-start gap-2 px-3 py-2.5">
                    <div class="flex h-6 w-6 shrink-0 items-center justify-center border border-border bg-card font-mono text-[9px] font-medium text-muted">
                        {{ $person->initials() }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-medium text-fg">{{ $person->name }}</p>
                        <p class="truncate font-mono text-[10px] uppercase tracking-[0.08em] text-muted">
                            {{ $person->position?->name ?? 'No position' }}
                        </p>
                    </div>
                </div>

                @foreach ($days as $day)
                    @php
                        $leave = $leavesByCell->get($person->id.'|'.$day->toDateString());
                        $cellShifts = $roster->get($person->id.'|'.$day->toDateString(), collect());
                        $leaveShifts = $cellShifts->filter(
                            fn ($shift) => $leave && $shift->status === 'cancelled' && $shift->replacements->isEmpty()
                        );
                        $visibleShifts = $cellShifts->reject(
                            fn ($shift) => $leave && $shift->status === 'cancelled'
                        );
                    @endphp

                    <div @class([
                        'min-h-[4.25rem] border-l border-border p-1',
                        'bg-primary/[0.04]' => $day->isToday(),
                        'bg-subtle/30' => $day->isWeekend() && ! $day->isToday(),
                    ])>
                        <div class="space-y-1">
                            @foreach ($visibleShifts as $shift)
                                @php
                                    $slug = $person->position?->slug;
                                    $tone = match ($slug) {
                                        'doctor' => 'border-l-accent',
                                        'nurse' => 'border-l-success',
                                        default => 'border-l-muted',
                                    };
                                    $isCancelled = $shift->status === 'cancelled';
                                @endphp

                                <a @if ($canEdit && ! $isCancelled) href="{{ route('schedule.edit', $shift) }}" @endif
                                   @class([
                                       'block rounded-sm border border-border border-l-2 px-1.5 py-0.5 transition-colors hover:border-fg',
                                       $tone,
                                       'bg-card' => ! $isCancelled,
                                       'bg-subtle/50 opacity-60' => $isCancelled,
                                   ])>
                                    <p @class([
                                        'font-mono text-[11px] font-medium leading-tight tabular',
                                        'text-fg' => ! $isCancelled,
                                        'text-muted line-through' => $isCancelled,
                                    ])>
                                        {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }}
                                        @if ($shift->isOvernight())
                                            <span class="text-[10px] uppercase text-amber-700 dark:text-amber-400">+1</span>
                                        @endif
                                    </p>
                                    @if ($shift->department)
                                        <p class="truncate font-mono text-[10px] uppercase tracking-[0.06em] text-muted">
                                            {{ $shift->department->name }}
                                        </p>
                                    @endif
                                </a>
                            @endforeach

                            @if ($leave)
                                <div class="rounded-sm border border-dashed border-amber-600/50 bg-amber-50/60 px-1.5 py-1 dark:bg-amber-950/20">
                                    <p class="font-mono text-[10px] font-medium uppercase tracking-[0.08em] text-amber-700 dark:text-amber-400">
                                        On leave
                                    </p>
                                    <p class="truncate font-mono text-[9px] uppercase tracking-[0.06em] text-muted">
                                        {{ ucfirst($leave->leave_type) }}
                                    </p>
                                </div>

                                @if ($canEdit && $leaveShifts->isNotEmpty())
                                    @foreach ($leaveShifts as $leaveShift)
                                        <a href="{{ route('schedule.reassign', $leaveShift) }}"
                                           class="block rounded-sm border border-accent/40 bg-card px-1.5 py-1 text-center font-mono text-[9px] font-medium uppercase tracking-[0.08em] text-accent transition-colors hover:border-accent hover:bg-accent/5">
                                            Assign cover · {{ $leaveShift->starts_at->format('H:i') }}
                                        </a>
                                    @endforeach
                                @elseif ($leaveShifts->isNotEmpty())
                                    <p class="px-0.5 font-mono text-[9px] uppercase tracking-[0.08em] text-muted">Cover needed</p>
                                @endif
                            @endif
                        </div>

                        @if ($canEdit && $cellShifts->isEmpty() && ! $leave)
                            <a href="{{ route('schedule.create', ['date' => $day->toDateString(), 'user_id' => $person->id]) }}"
                               class="flex h-8 items-center justify-center font-mono text-[10px] text-muted/60 transition hover:text-primary"
                               title="Add shift for {{ $person->name }} on {{ $day->toDateString() }}">+</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @empty
            <p class="px-4 py-12 text-center text-sm text-muted">No active staff in this branch.</p>
        @endforelse

        {{-- Standby / on-call row --}}
        <div class="grid border-t border-border bg-subtle/20"
             style="grid-template-columns: 13rem repeat({{ count($days) }}, minmax(0, 1fr));">
            <div class="px-3 py-2.5">
                <p class="font-mono text-[9px] font-medium uppercase tracking-[0.18em] text-muted">Standby</p>
                <p class="mt-1 text-[12px] font-medium text-fg">On-call duties</p>
            </div>

            @foreach ($days as $day)
                @php $dayStandby = $standbyByDay->get($day->toDateString(), collect()); @endphp

                <div @class([
                    'min-h-[3.5rem] border-l border-border p-1',
                    'bg-primary/[0.04]' => $day->isToday(),
                    'bg-subtle/30' => $day->isWeekend() && ! $day->isToday(),
                ])>
                    <div class="space-y-1">
                        @forelse ($dayStandby as $duty)
                            <a @if ($canEdit) href="{{ route('standby.edit', ['standby' => $duty, 'return' => 'schedule']) }}" @endif
                               @class([
                                   'block rounded-sm border border-border border-l-2 border-l-amber-600/70 bg-card px-1.5 py-1 transition-colors',
                                   'hover:border-fg' => $canEdit,
                               ])>
                                <p class="truncate text-[11px] font-medium text-fg">{{ $duty->user?->name ?? 'Unassigned' }}</p>
                                <p class="truncate font-mono text-[9px] uppercase tracking-[0.06em] text-muted">
                                    On call
                                    @if ($duty->starts_at && $duty->ends_at)
                                        · {{ $duty->starts_at->format('H:i') }}–{{ $duty->ends_at->format('H:i') }}
                                    @endif
                                </p>
                                <p class="truncate font-mono text-[9px] uppercase tracking-[0.06em] text-muted">
                                    {{ $duty->user?->position?->name ?? 'No position' }}
                                    @if ($duty->department) / {{ $duty->department->name }} @endif
                                </p>
                            </a>
                        @empty
                            @if ($canEdit)
                                <a href="{{ route('standby.create', ['date' => $day->toDateString(), 'branch' => $branch->id, 'return' => 'schedule']) }}"
                                   class="flex h-8 items-center justify-center font-mono text-[10px] text-muted/60 transition hover:text-primary"
                                   title="Add standby duty on {{ $day->toDateString() }}">+</a>
                            @else
                                <p class="px-1 py-1 font-mono text-[9px] uppercase tracking-[0.08em] text-muted/60">—</p>
                            @endif
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
