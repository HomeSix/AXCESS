{{--
    Standby month grid: one cell per day listing on-call duties.
    Expects: $gridStart, $gridEnd, $standbyByDay, $canEdit, $rangeStart, $branch.
--}}
<div class="overflow-hidden rounded-lg border border-border">
    <div class="grid grid-cols-7 border-b border-border bg-subtle/40">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $label)
            <div class="px-2 py-2 text-center font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-muted">{{ $label }}</div>
        @endforeach
    </div>

    <div class="grid grid-cols-7">
        @php $day = $gridStart->copy(); @endphp

        @while ($day->lessThanOrEqualTo($gridEnd))
            @php
                $dayStandby = $standbyByDay->get($day->toDateString(), collect());
                $inMonth = $day->month === $rangeStart->month;
                $isToday = $day->isToday();
            @endphp

            <div @class([
                'min-h-[7rem] border-b border-r border-border p-1.5 [&:nth-child(7n)]:border-r-0',
                'bg-subtle/50' => ! $inMonth,
                'bg-primary/5' => $isToday,
            ])>
                <div class="mb-1 flex items-center justify-between">
                    <span @class([
                        'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold tabular',
                        'bg-primary text-primary-foreground' => $isToday,
                        'text-muted' => ! $isToday && ! $inMonth,
                        'text-fg' => ! $isToday && $inMonth,
                    ])>{{ $day->day }}</span>

                    @if ($canEdit && $inMonth)
                        <a href="{{ route('standby.create', ['date' => $day->toDateString(), 'branch' => $branch->id, 'return' => 'schedule']) }}"
                           class="inline-flex h-5 w-5 items-center justify-center rounded text-muted/60 transition hover:bg-card hover:text-primary"
                           title="Add standby duty">+</a>
                    @endif
                </div>

                <div class="space-y-1">
                    @forelse ($dayStandby as $duty)
                        <a @if ($canEdit) href="{{ route('standby.edit', ['standby' => $duty, 'return' => 'schedule']) }}" @endif
                           @class([
                               'block truncate rounded-sm border border-border border-l-2 border-l-amber-600/70 bg-card px-1.5 py-0.5 text-[11px]',
                               'text-fg' => $duty->status !== 'cancelled',
                               'text-muted line-through opacity-60' => $duty->status === 'cancelled',
                           ])>
                            <span class="font-medium">{{ $duty->user?->name ?? 'Unassigned' }}</span>
                            <span class="font-mono text-[9px] uppercase tracking-[0.06em] text-muted">· On call</span>
                        </a>
                    @empty
                        @if ($inMonth)
                            <p class="px-0.5 font-mono text-[9px] uppercase tracking-[0.06em] text-muted/50">No standby</p>
                        @endif
                    @endforelse
                </div>
            </div>

            @php $day->addDay(); @endphp
        @endwhile
    </div>
</div>
