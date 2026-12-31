{{-- Month grid. Expects: $gridStart, $gridEnd, $shiftsByDay, $canEdit, $rangeStart. --}}
<div class="overflow-hidden rounded-lg border border-zinc-200">
    <div class="grid grid-cols-7 border-b border-zinc-200 bg-zinc-50">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $label)
            <div class="px-2 py-2 text-center text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ $label }}</div>
        @endforeach
    </div>

    <div class="grid grid-cols-7">
        @php $day = $gridStart->copy(); @endphp

        @while ($day->lessThanOrEqualTo($gridEnd))
            @php
                $dayLeaves = $leavesByDay->get($day->toDateString(), collect());
                $dayShifts = $shiftsByDay->get($day->toDateString(), collect())->reject(
                    fn ($shift) => $shift->status === 'cancelled'
                        && $dayLeaves->contains('user_id', $shift->user_id)
                );
                $dayStandby = ($inlineStandby ?? false)
                    ? $standbyByDay->get($day->toDateString(), collect())
                    : collect();
                $inMonth = $day->month === $rangeStart->month;
                $isToday = $day->isToday();
            @endphp

            <div @class([
                'min-h-[7rem] border-b border-r border-zinc-100 p-1.5 last:border-r-0',
                'bg-zinc-50/70' => ! $inMonth,
                'bg-primary/5' => $isToday,
            ])>
                <div class="mb-1 flex items-center justify-between">
                    <span @class([
                        'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold',
                        'bg-primary text-primary-foreground' => $isToday,
                        'text-zinc-400' => ! $isToday && ! $inMonth,
                        'text-zinc-700' => ! $isToday && $inMonth,
                    ])>{{ $day->day }}</span>

                    @if ($canEdit && $inMonth)
                        <a href="{{ route('schedule.create', ['date' => $day->toDateString()]) }}"
                           class="inline-flex h-5 w-5 items-center justify-center rounded text-zinc-300 transition hover:bg-white hover:text-primary"
                           title="Add shift">+</a>
                    @endif
                </div>

                <div class="space-y-1">
                    @foreach ($dayShifts->take(3) as $shift)
                        <div class="truncate rounded border border-zinc-200 bg-white px-1.5 py-0.5 text-[11px] text-zinc-700">
                            <span class="font-medium">{{ $shift->starts_at->format('H:i') }}</span>
                            {{ $shift->user?->name }}
                        </div>
                    @endforeach

                    @foreach ($dayLeaves as $leave)
                        <div class="truncate rounded border border-dashed border-amber-600/40 px-1.5 py-0.5 text-[11px] text-amber-700 dark:text-amber-400">
                            {{ $leave->user?->name }} · On leave
                        </div>
                    @endforeach

                    @foreach ($dayStandby as $duty)
                        <div @class([
                            'truncate rounded border border-amber-600/30 bg-amber-50/50 px-1.5 py-0.5 text-[11px] text-amber-800 dark:bg-amber-950/20 dark:text-amber-300',
                            'line-through opacity-60' => $duty->status === 'cancelled',
                        ])>
                            Standby
                            @if ($duty->starts_at && $duty->ends_at)
                                · {{ $duty->starts_at->format('H:i') }}–{{ $duty->ends_at->format('H:i') }}
                            @endif
                        </div>
                    @endforeach

                    @if ($dayShifts->count() > 3)
                        <a href="{{ route('schedule.index', ['week' => $day->toDateString(), 'branch' => $branch->id, 'view' => 'week']) }}"
                           class="block px-1 text-[11px] font-medium text-primary hover:underline">
                            +{{ $dayShifts->count() - 3 }} more
                        </a>
                    @endif
                </div>
            </div>

            @php $day->addDay(); @endphp
        @endwhile
    </div>
</div>
