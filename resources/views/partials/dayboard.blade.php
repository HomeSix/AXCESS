{{--
    Single-day time board.
    Expects: $day, $shifts, $lanes (staff collection), $openMin, $closeMin, $canEdit.
    One lane per staff member, including people with no shift today.
--}}
@php
    $hourHeight = 56;
    $totalMinutes = max(1, $closeMin - $openMin);
    $height = ($totalMinutes / 60) * $hourHeight;
    $startHour = intdiv($openMin, 60);
    $endHour = intdiv($closeMin + 59, 60);

    $laneUsers = ($lanes ?? collect())->values();
    $laneCount = max(1, $laneUsers->count());
    $laneOf = $laneUsers->pluck('id')->flip();

    $blocks = [];

    foreach ($shifts->sortBy('starts_at') as $shift) {
        $startMin = $shift->starts_at->hour * 60 + $shift->starts_at->minute;
        $endMin = $shift->ends_at->hour * 60 + $shift->ends_at->minute;

        if ($shift->ends_at->toDateString() !== $shift->starts_at->toDateString()) {
            $endMin += 1440;
        }

        if ($startMin >= $closeMin || $endMin <= $openMin) {
            continue;
        }

        $blocks[] = [
            'shift' => $shift,
            'lane' => (int) ($laneOf[$shift->user_id] ?? 0),
            'top' => max(0, $startMin - $openMin) / 60 * $hourHeight,
            'height' => max(24, (min($totalMinutes, $endMin - $openMin) - max(0, $startMin - $openMin)) / 60 * $hourHeight),
        ];
    }
@endphp

@if ($laneUsers->isNotEmpty())
    <div class="flex">
        <div class="w-14 shrink-0"></div>
        <div class="grid min-w-0 flex-1" style="grid-template-columns: repeat({{ $laneCount }}, minmax(0, 1fr));">
            @foreach ($laneUsers as $person)
                <div class="border-l border-border/60 px-1.5 pb-1.5">
                    <p class="truncate font-mono text-[8px] uppercase tracking-[0.08em] text-muted" title="{{ $person->name }}">
                        {{ $person->name }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="flex border-t border-border">
    {{-- Clock axis --}}
    <div class="w-14 shrink-0 border-r border-border" style="height: {{ $height }}px">
        @for ($h = $startHour; $h < $endHour; $h++)
            <div class="relative" style="height: {{ $hourHeight }}px">
                <span class="absolute -top-1.5 right-2 font-mono text-[9px] tabular text-muted">
                    {{ sprintf('%02d:00', $h % 24) }}
                </span>
            </div>
        @endfor
    </div>

    {{-- Board --}}
    <div class="relative min-w-0 flex-1" style="height: {{ $height }}px">
        {{-- hour rules --}}
        <div class="pointer-events-none absolute inset-0"
             style="background-image: repeating-linear-gradient(to bottom, transparent 0, transparent {{ $hourHeight - 1 }}px, rgb(var(--border) / 0.55) {{ $hourHeight - 1 }}px, rgb(var(--border) / 0.55) {{ $hourHeight }}px);"></div>

        {{-- lane dividers --}}
        <div class="pointer-events-none absolute inset-0 grid"
             style="grid-template-columns: repeat({{ $laneCount }}, minmax(0, 1fr));">
            @for ($i = 0; $i < $laneCount; $i++)
                <div class="border-l border-border/50 first:border-l-0"></div>
            @endfor
        </div>

        @forelse ($blocks as $block)
            @php
                $shift = $block['shift'];
                $slug = $shift->user?->position?->slug;
                $edge = match ($slug) {
                    'doctor' => 'border-l-accent',
                    'nurse' => 'border-l-success',
                    default => 'border-l-muted',
                };
                $left = ($block['lane'] / $laneCount) * 100;
                $width = (1 / $laneCount) * 100;
            @endphp

            <a @if ($canEdit) href="{{ route('schedule.edit', $shift) }}" @endif
               class="group absolute overflow-hidden rounded-sm border border-border border-l-2 bg-card px-1.5 py-1 transition-colors hover:border-fg {{ $edge }}"
               style="top: {{ $block['top'] }}px; height: {{ $block['height'] }}px; left: calc({{ $left }}% + 3px); width: calc({{ $width }}% - 6px);">
                <p class="truncate font-mono text-[10px] font-medium leading-tight tabular text-fg">
                    {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }}
                    @if ($shift->isOvernight())
                        <span class="text-[9px] uppercase text-amber-700 dark:text-amber-400">+1</span>
                    @endif
                </p>
                @if ($block['height'] > 34)
                    <p class="truncate text-[12px] font-medium leading-tight text-fg">{{ $shift->user?->name }}</p>
                @endif
                @if ($block['height'] > 56)
                    <p class="truncate font-mono text-[8px] uppercase tracking-[0.08em] text-muted">
                        {{ $shift->user?->position?->name }}
                        @if ($shift->department) / {{ $shift->department->name }} @endif
                    </p>
                @endif
                @if ($block['height'] > 84 && $shift->breaks->isNotEmpty())
                    <p class="truncate font-mono text-[9px] leading-tight text-muted tabular">
                        break {{ $shift->breaks->first()->starts_at->format('H:i') }}–{{ $shift->breaks->first()->ends_at->format('H:i') }}
                    </p>
                @endif
            </a>
        @empty
            <div class="absolute inset-0 flex items-center justify-center">
                <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-muted">No shifts scheduled</p>
            </div>
        @endforelse

        {{-- Shifts outside opening hours --}}
        @php
            $outside = $shifts->filter(function ($shift) use ($openMin, $closeMin) {
                $startMin = $shift->starts_at->hour * 60 + $shift->starts_at->minute;

                return $startMin < $openMin || $startMin >= $closeMin;
            });
        @endphp

        @if ($outside->isNotEmpty())
            <div class="absolute inset-x-1 bottom-1 flex flex-wrap gap-1">
                @foreach ($outside as $shift)
                    <span class="rounded-sm border border-border bg-card px-1.5 py-0.5 font-mono text-[9px] uppercase tracking-[0.08em] text-muted">
                        {{ $shift->user?->name }} · {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }} outside
                    </span>
                @endforeach
            </div>
        @endif
    </div>
</div>
