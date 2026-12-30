@php
    $isMonth = $view === 'month';
    $isStandby = $mode === 'standby';

    $prevParams = $isMonth
        ? ['month' => $rangeStart->copy()->subMonth()->format('Y-m')]
        : ['week' => $rangeStart->copy()->subWeek()->toDateString()];

    $nextParams = $isMonth
        ? ['month' => $rangeStart->copy()->addMonth()->format('Y-m')]
        : ['week' => $rangeStart->copy()->addWeek()->toDateString()];

    $todayParams = $isMonth
        ? ['month' => now()->format('Y-m')]
        : ['week' => now()->startOfWeek()->toDateString()];

    // Switching to Week should land on the current week when browsing the current
    // month, otherwise on the week containing the first of the month being viewed.
    $weekAnchor = ($isMonth && $rangeStart->isSameMonth(now()))
        ? now()->startOfWeek()
        : $rangeStart->copy()->startOfWeek();

    $weekLink = ['view' => 'week', 'week' => $weekAnchor->toDateString()];
    $monthLink = ['view' => 'month', 'month' => $rangeStart->format('Y-m')];

    $modeLinkBase = $isMonth
        ? ['view' => 'month', 'month' => $rangeStart->format('Y-m')]
        : ['week' => $rangeStart->toDateString()];

    if ($isStandby) {
        $prevParams['mode'] = 'standby';
        $nextParams['mode'] = 'standby';
        $todayParams['mode'] = 'standby';
        $weekLink['mode'] = 'standby';
        $monthLink['mode'] = 'standby';
    }

    if ($actor->isAdmin()) {
        $prevParams['branch'] = $branch->id;
        $nextParams['branch'] = $branch->id;
        $todayParams['branch'] = $branch->id;
        $weekLink['branch'] = $branch->id;
        $monthLink['branch'] = $branch->id;
        $modeLinkBase['branch'] = $branch->id;
    }

    $standbyModeLink = $modeLinkBase + ['mode' => 'standby'];

    $title = $isMonth
        ? $rangeStart->format('F Y')
        : $rangeStart->format('j M').' – '.$rangeStart->copy()->addDays(6)->format('j M Y');
@endphp

<div class="flex flex-col gap-3 border-b border-zinc-100 pb-4 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex items-center gap-2">
        <x-button :href="route('schedule.index', $prevParams)" size="sm" variant="outline" aria-label="Previous">‹</x-button>
        <x-button :href="route('schedule.index', $todayParams)" size="sm" variant="outline">Today</x-button>
        <x-button :href="route('schedule.index', $nextParams)" size="sm" variant="outline" aria-label="Next">›</x-button>

        <p class="ml-2 text-sm font-semibold text-zinc-900">
            {{ $title }}
            @if ($isStandby)
                <span class="ml-1 font-mono text-[10px] font-medium uppercase tracking-[0.12em] text-amber-700 dark:text-amber-400">· Standby</span>
            @endif
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if ($actor->isAdmin())
            <form method="GET" action="{{ route('schedule.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="view" value="{{ $view }}">
                @if ($isStandby)
                    <input type="hidden" name="mode" value="standby">
                @endif
                @if ($isMonth)
                    <input type="hidden" name="month" value="{{ $rangeStart->format('Y-m') }}">
                @else
                    <input type="hidden" name="week" value="{{ $rangeStart->toDateString() }}">
                @endif

                <x-select name="branch" class="w-40" onchange="this.form.submit()">
                    @foreach ($branches as $option)
                        <option value="{{ $option->id }}" @selected($option->id === $branch->id)>{{ $option->name }}</option>
                    @endforeach
                </x-select>
            </form>
        @else
            <span class="rounded-md bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-600">{{ $branch->name }}</span>
        @endif

        @if ($canEdit)
            <div class="inline-flex rounded-md border border-zinc-300 bg-white p-0.5">
                <a href="{{ route('schedule.index', $modeLinkBase) }}"
                   @class([
                       'rounded px-2.5 py-1 text-xs font-medium transition',
                       'bg-primary text-primary-foreground' => ! $isStandby,
                       'text-zinc-600 hover:bg-zinc-100' => $isStandby,
                   ])>Schedule</a>
                <a href="{{ route('schedule.index', $standbyModeLink) }}"
                   @class([
                       'rounded px-2.5 py-1 text-xs font-medium transition',
                       'bg-primary text-primary-foreground' => $isStandby,
                       'text-zinc-600 hover:bg-zinc-100' => ! $isStandby,
                   ])>Standby</a>
            </div>
        @endif

        <div class="inline-flex rounded-md border border-zinc-300 bg-white p-0.5">
            <a href="{{ route('schedule.index', $weekLink) }}"
               @class([
                   'rounded px-2.5 py-1 text-xs font-medium transition',
                   'bg-primary text-primary-foreground' => ! $isMonth,
                   'text-zinc-600 hover:bg-zinc-100' => $isMonth,
               ])>Week</a>
            <a href="{{ route('schedule.index', $monthLink) }}"
               @class([
                   'rounded px-2.5 py-1 text-xs font-medium transition',
                   'bg-primary text-primary-foreground' => $isMonth,
                   'text-zinc-600 hover:bg-zinc-100' => ! $isMonth,
               ])>Month</a>
        </div>

        @if ($canEdit && $isStandby)
            @php
                $standbyParams = [
                    'date' => $rangeStart->toDateString(),
                    'return' => 'schedule',
                ];
                if ($actor->isAdmin()) {
                    $standbyParams['branch'] = $branch->id;
                }
            @endphp
            <x-button :href="route('standby.create', $standbyParams)" size="sm">Add duty</x-button>
        @elseif ($canEdit)
            <x-button :href="route('schedule.create')" size="sm">Add shift</x-button>
        @endif
    </div>
</div>

@if (session('status'))
    <div class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">
        {{ session('status') }}
    </div>
@endif
