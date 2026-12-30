{{--
    Standby week board: one column per day listing on-call duties.
    Expects: $days, $standbyByDay, $canEdit, $branch.
--}}
<div class="overflow-x-auto border border-border">
    <div class="min-w-[920px]">
        <div class="grid grid-cols-7 border-b border-border bg-subtle/40">
            @foreach ($days as $day)
                <div @class([
                    'border-l border-border px-2 py-2 first:border-l-0',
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

        <div class="grid grid-cols-7">
            @foreach ($days as $day)
                @php $dayStandby = $standbyByDay->get($day->toDateString(), collect()); @endphp

                <div @class([
                    'min-h-[9rem] border-l border-border p-1.5 first:border-l-0',
                    'bg-primary/[0.04]' => $day->isToday(),
                    'bg-subtle/30' => $day->isWeekend() && ! $day->isToday(),
                ])>
                    <div class="space-y-1">
                        @forelse ($dayStandby as $duty)
                            <a @if ($canEdit) href="{{ route('standby.edit', ['standby' => $duty, 'return' => 'schedule']) }}" @endif
                               @class([
                                   'block rounded-sm border border-border border-l-2 border-l-amber-600/70 bg-card px-1.5 py-1 transition-colors',
                                   'hover:border-fg' => $canEdit,
                                   'opacity-60' => $duty->status === 'cancelled',
                               ])>
                                <p @class([
                                    'truncate text-[12px] font-medium',
                                    'text-fg' => $duty->status !== 'cancelled',
                                    'text-muted line-through' => $duty->status === 'cancelled',
                                ])>
                                    {{ $duty->user?->name ?? 'Unassigned' }}
                                </p>
                                <p class="truncate font-mono text-[9px] uppercase tracking-[0.06em] text-muted">
                                    {{ $duty->user?->position?->name ?? 'No position' }}
                                    @if ($duty->department) / {{ $duty->department->name }} @endif
                                </p>
                                <p class="truncate font-mono text-[9px] uppercase tracking-[0.06em] text-muted tabular">
                                    @if ($duty->starts_at && $duty->ends_at)
                                        {{ $duty->starts_at->format('H:i') }}–{{ $duty->ends_at->format('H:i') }}
                                    @else
                                        All day
                                    @endif
                                </p>
                                <p class="mt-0.5 font-mono text-[9px] uppercase tracking-[0.08em] {{ $duty->status === 'cancelled' ? 'text-danger' : 'text-amber-700 dark:text-amber-400' }}">
                                    {{ $duty->status === 'cancelled' ? 'Cancelled' : 'On call' }}
                                </p>
                            </a>
                        @empty
                            @unless ($canEdit)
                                <p class="px-1 py-1 font-mono text-[9px] uppercase tracking-[0.08em] text-muted/60">No standby</p>
                            @endunless
                        @endforelse
                    </div>

                    @if ($canEdit)
                        <a href="{{ route('standby.create', ['date' => $day->toDateString(), 'branch' => $branch->id, 'return' => 'schedule']) }}"
                           class="mt-1 flex h-8 items-center justify-center font-mono text-[10px] text-muted/60 transition hover:text-primary"
                           title="Add standby duty on {{ $day->toDateString() }}">+ Add duty</a>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
