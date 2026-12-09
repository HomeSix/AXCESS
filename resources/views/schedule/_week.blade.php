{{-- Week grid. Expects: $rangeStart, $shiftsByDay, $canEdit. --}}
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-7">
    @for ($i = 0; $i < 7; $i++)
        @php
            $day = $rangeStart->copy()->addDays($i);
            $dayShifts = $shiftsByDay->get($day->toDateString(), collect());
            $isToday = $day->isToday();
        @endphp

        <div @class([
            'flex min-h-[8rem] flex-col rounded-lg border bg-zinc-50/60',
            'border-primary/40 bg-primary/5' => $isToday,
            'border-zinc-200' => ! $isToday,
        ])>
            <div class="flex items-center justify-between border-b border-zinc-200/70 px-3 py-2">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ $day->format('D') }}</p>
                    <p @class(['text-sm font-semibold', 'text-primary' => $isToday, 'text-zinc-900' => ! $isToday])>
                        {{ $day->format('j M') }}
                    </p>
                </div>

                @if ($canEdit)
                    <a href="{{ route('schedule.create', ['date' => $day->toDateString()]) }}"
                       class="inline-flex h-6 w-6 items-center justify-center rounded text-zinc-400 transition hover:bg-white hover:text-primary"
                       title="Add shift on {{ $day->toDateString() }}">+</a>
                @endif
            </div>

            <div class="flex-1 space-y-1.5 p-2">
                @forelse ($dayShifts as $shift)
                    @include('schedule._shift', ['shift' => $shift, 'canEdit' => $canEdit])
                @empty
                    <p class="px-1 py-4 text-center text-[11px] text-zinc-400">No shifts</p>
                @endforelse
            </div>
        </div>
    @endfor
</div>
