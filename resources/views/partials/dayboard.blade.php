{{--
    Single-day timeline: one row per staff member, time running left to right.
    Expects: $day, $shifts, $lanes (staff collection), $openMin, $closeMin, $canEdit.
--}}
@php
    $rowHeight = 56;
    $totalMinutes = max(1, $closeMin - $openMin);
    $startHour = intdiv($openMin, 60);
    $endHour = intdiv($closeMin + 59, 60);

    $staff = ($lanes ?? collect())->values();

    // If no staff list was supplied, fall back to the people who have shifts.
    if ($staff->isEmpty()) {
        $staff = $shifts->pluck('user')->filter()->unique('id')->values();
    }

    $shiftsByUser = $shifts->groupBy('user_id');

    $nowMinutes = now()->hour * 60 + now()->minute;
    $nowPercent = ($nowMinutes > $openMin && $nowMinutes < $closeMin)
        ? (($nowMinutes - $openMin) / $totalMinutes) * 100
        : null;
@endphp

<div class="border-t border-border">
    {{-- Time header --}}
    <div class="flex border-b border-border">
        <div class="w-40 shrink-0 border-r border-border px-2 py-1.5 sm:w-48">
            <p class="font-mono text-[10px] uppercase tracking-[0.16em] text-muted">Staff</p>
        </div>
        <div class="relative h-6 flex-1">
            @for ($h = $startHour; $h <= $endHour; $h++)
                @php $left = (($h * 60 - $openMin) / $totalMinutes) * 100; @endphp
                <span class="absolute top-1 -translate-x-1/2 font-mono text-[10px] tabular text-muted"
                      style="left: {{ $left }}%;">{{ sprintf('%02d', $h % 24) }}</span>
            @endfor
        </div>
    </div>

    {{-- Staff rows --}}
    @forelse ($staff as $person)
        @php
            $personShifts = $shiftsByUser->get($person->id, collect());
            $onLeave = ($leaves ?? collect())->get($person->id);
        @endphp

        <div class="flex border-b border-border/60 last:border-b-0">
            <div class="w-40 shrink-0 border-r border-border px-2 py-2 sm:w-48">
                <p class="truncate text-[13px] font-medium leading-tight text-fg">{{ $person->name }}</p>
                <p class="truncate font-mono text-[10px] uppercase tracking-[0.06em] text-muted">
                    {{ $person->position?->name ?? 'No position' }}
                </p>
            </div>

            <div class="relative flex-1" style="height: {{ $rowHeight }}px;">
                {{-- Hour rules --}}
                <div class="pointer-events-none absolute inset-0"
                     style="background-image: repeating-linear-gradient(to right, transparent 0, transparent calc({{ 100 / max(1, $endHour - $startHour) }}% - 1px), rgb(var(--border) / 0.5) calc({{ 100 / max(1, $endHour - $startHour) }}% - 1px), rgb(var(--border) / 0.5) calc({{ 100 / max(1, $endHour - $startHour) }}%));"></div>

                @if ($nowPercent !== null)
                    <div class="pointer-events-none absolute inset-y-0 z-10 border-l border-primary/50"
                         style="left: {{ $nowPercent }}%;"></div>
                @endif

                @if ($onLeave && $personShifts->isEmpty())
                    <span class="absolute inset-y-2 left-2 z-0 flex items-center rounded-sm border border-dashed border-amber-600/40 px-2 font-mono text-[10px] uppercase tracking-[0.1em] text-amber-700 dark:text-amber-400">
                        On leave
                    </span>
                @endif

                @foreach ($personShifts as $shift)
                    @php
                        $startMin = $shift->starts_at->hour * 60 + $shift->starts_at->minute;
                        $endMin = $shift->ends_at->hour * 60 + $shift->ends_at->minute;

                        if ($shift->ends_at->toDateString() !== $shift->starts_at->toDateString()) {
                            $endMin += 1440;
                        }

                        $visible = $startMin < $closeMin && $endMin > $openMin;

                        $leftPct = (max(0, $startMin - $openMin) / $totalMinutes) * 100;
                        $widthPct = ((min($totalMinutes, $endMin - $openMin) - max(0, $startMin - $openMin)) / $totalMinutes) * 100;

                        $slug = $person->position?->slug;
                        $edge = match ($slug) {
                            'doctor' => 'border-l-accent',
                            'nurse' => 'border-l-success',
                            default => 'border-l-muted',
                        };
                        $isCancelled = $shift->status === 'cancelled';
                    @endphp

                    @if ($visible)
                        <a @if ($canEdit && ! $isCancelled) href="{{ route('schedule.edit', $shift) }}" @endif
                           @class([
                               'group absolute top-1.5 z-20 overflow-hidden rounded-sm border border-border border-l-2 bg-card px-1.5 py-1 transition-colors hover:border-fg',
                               $edge,
                               'opacity-60' => $isCancelled,
                           ])
                           style="left: {{ $leftPct }}%; width: max(3rem, {{ $widthPct }}%); height: {{ $rowHeight - 12 }}px;">
                            <p @class([
                                'truncate font-mono text-[11px] font-medium leading-tight tabular',
                                'text-fg' => ! $isCancelled,
                                'text-muted line-through' => $isCancelled,
                            ])>
                                {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }}
                                @if ($shift->isOvernight())
                                    <span class="text-[10px] uppercase text-amber-700 dark:text-amber-400">+1</span>
                                @endif
                            </p>
                            <p class="truncate font-mono text-[10px] uppercase tracking-[0.06em] text-muted">
                                {{ $shift->department?->name ?? 'No department' }}
                                @if ($shift->breaks->isNotEmpty())
                                    · break {{ $shift->breaks->first()->starts_at->format('H:i') }}–{{ $shift->breaks->first()->ends_at->format('H:i') }}
                                @endif
                            </p>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    @empty
        <p class="px-4 py-10 text-center text-sm text-muted">No staff to show.</p>
    @endforelse

    {{-- Shifts outside opening hours --}}
    @php
        $outside = $shifts->filter(function ($shift) use ($openMin, $closeMin) {
            $startMin = $shift->starts_at->hour * 60 + $shift->starts_at->minute;

            return $startMin < $openMin || $startMin >= $closeMin;
        });
    @endphp

    @if ($outside->isNotEmpty())
        <div class="flex flex-wrap gap-1 border-t border-border px-2 py-2">
            @foreach ($outside as $shift)
                <span class="rounded-sm border border-border bg-card px-1.5 py-0.5 font-mono text-[10px] uppercase tracking-[0.06em] text-muted">
                    {{ $shift->user?->name }} · {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }} outside
                </span>
            @endforeach
        </div>
    @endif
</div>
