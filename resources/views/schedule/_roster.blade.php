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
                        $cellShifts = $roster->get($person->id.'|'.$day->toDateString(), collect());
                    @endphp

                    <div @class([
                        'min-h-[4.25rem] border-l border-border p-1',
                        'bg-primary/[0.04]' => $day->isToday(),
                        'bg-subtle/30' => $day->isWeekend() && ! $day->isToday(),
                    ])>
                        <div class="space-y-1">
                            @foreach ($cellShifts as $shift)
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
                        </div>

                        @if ($canEdit && $cellShifts->isEmpty())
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
    </div>
</div>
