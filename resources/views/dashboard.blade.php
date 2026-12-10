<x-layouts.app :title="$actor->role === 'staff' ? 'Today' : 'Today'">
    <div class="space-y-8">

        {{-- Masthead --}}
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3">
            <div class="min-w-0">
                <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-muted">
                    {{ now()->format('l, j F Y') }}
                    @unless ($actor->isAdmin()) · {{ $branch->name }} @endunless
                </p>
                <h2 class="mt-2 max-w-[22ch] font-display text-[clamp(2rem,3.4vw,2.75rem)] font-semibold leading-[1.02] tracking-[-0.035em] text-fg">
                    {{ $actor->role === 'staff' ? 'Your day' : $branch->name }}
                </h2>
            </div>

            <div class="flex items-end gap-3">
                @if ($actor->isAdmin())
                    <form method="GET" action="{{ route('dashboard') }}">
                        <x-select name="branch" class="w-44" onchange="this.form.submit()">
                            @foreach ($branches as $option)
                                <option value="{{ $option->id }}" @selected($option->id === $branch->id)>{{ $option->name }}</option>
                            @endforeach
                        </x-select>
                    </form>
                @endif

                @if ($actor->canManage())
                    <x-button :href="route('schedule.create')" size="sm">Add shift</x-button>
                @endif
            </div>
        </div>

        {{-- Status strip --}}
        @php
            $cells = $actor->role === 'staff'
                ? [
                    ['Shifts today', $stats['shifts_today'], 'assigned to you'],
                    ['Pending leave', $stats['pending_leave'], 'awaiting review'],
                    ['Standby today', $stats['standby_today'], 'on-call duty'],
                    ['Team shifts', $stats['shifts_today'], 'branch total'],
                ]
                : [
                    ['Active staff', $stats['active_staff'], 'in this branch'],
                    ['Shifts today', $stats['shifts_today'], 'scheduled'],
                    ['Pending leave', $stats['pending_leave'], 'needs review'],
                    ['Standby today', $stats['standby_today'], 'on-call duty'],
                ];
        @endphp

        <div class="grid grid-cols-2 border-y border-border sm:grid-cols-4">
            @foreach ($cells as [$label, $value, $hint])
                <div @class([
                    'px-4 py-4',
                    'border-l border-border' => ! $loop->first,
                    'border-t border-border sm:border-t-0' => $loop->index >= 2,
                ])>
                    <p class="font-mono text-[9px] font-medium uppercase tracking-[0.18em] text-muted">{{ $label }}</p>
                    <p class="mt-1.5 font-display text-3xl font-semibold leading-none tracking-[-0.03em] text-fg tabular">{{ $value }}</p>
                    <p class="mt-1.5 font-mono text-[10px] text-muted">{{ $hint }}</p>
                </div>
            @endforeach
        </div>

        {{-- Today board --}}
        <section>
            <header class="flex flex-wrap items-end justify-between gap-x-4 gap-y-2 border-b border-border pb-3">
                <div>
                    <h3 class="font-display text-xl font-semibold tracking-[-0.025em] text-fg">Today · hour board</h3>
                    <p class="mt-1 font-mono text-[10px] uppercase tracking-[0.14em] text-muted">
                        {{ sprintf('%02d:00', intdiv($openMin, 60)) }}–{{ sprintf('%02d:00', intdiv($closeMin, 60) % 24) }}
                        · {{ $shiftsToday->count() }} {{ Str::plural('shift', $shiftsToday->count()) }}
                        · one lane per staff member
                    </p>
                </div>
                <x-button :href="route('schedule.index')" size="sm" variant="ghost">Open schedule →</x-button>
            </header>

            <div class="pt-4">
                @include('partials.dayboard', [
                    'day' => now(),
                    'shifts' => $shiftsToday,
                    'openMin' => $openMin,
                    'closeMin' => $closeMin,
                    'canEdit' => $actor->canManage() && $actor->managesBranch($branch->id),
                ])
            </div>
        </section>

        <div class="grid gap-x-8 gap-y-10 lg:grid-cols-12">
            {{-- Coverage --}}
            @if ($coverage)
                <section class="lg:col-span-7">
                    <header class="flex flex-wrap items-end justify-between gap-2 border-b border-border pb-3">
                        <h3 class="font-display text-xl font-semibold tracking-[-0.025em] text-fg">Coverage status</h3>
                        <form method="GET" action="{{ route('dashboard') }}">
                            @if ($actor->isAdmin())
                                <input type="hidden" name="branch" value="{{ $branch->id }}">
                            @endif
                            <input type="date" name="coverage_date" value="{{ $coverageDate->toDateString() }}"
                                   onchange="this.form.submit()"
                                   class="border border-border bg-card px-2 py-1 font-mono text-[11px] text-fg focus:border-primary focus:outline-none">
                        </form>
                    </header>

                    <div class="pt-4">
                        <div class="flex flex-wrap items-baseline gap-2">
                            @if ($coverage['ok'])
                                <x-badge variant="success">Coverage OK</x-badge>
                            @else
                                <x-badge variant="danger">{{ count($coverage['violations']) }} gap{{ count($coverage['violations']) === 1 ? '' : 's' }}</x-badge>
                            @endif
                            <span class="font-mono text-[10px] uppercase tracking-[0.12em] text-muted">
                                {{ count($coverage['slots']) }} slots · {{ $coverageDate->format('j M') }}
                            </span>
                        </div>

                        @if (! $coverage['ok'])
                            <div class="mt-4 max-h-72 divide-y divide-border/60 overflow-y-auto">
                                @foreach ($coverage['violations'] as $slot)
                                    <div class="flex items-baseline gap-4 py-2">
                                        <span class="w-12 shrink-0 font-mono text-[11px] font-medium tabular text-danger">{{ $slot['time']->format('H:i') }}</span>
                                        <div class="min-w-0">
                                            @foreach ($slot['messages'] as $message)
                                                <p class="text-[13px] leading-snug text-fg-soft">{{ $message }}</p>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Personal rail --}}
            <div class="space-y-8 lg:col-span-5">
                @if ($leaveBalance)
                    <section>
                        <header class="border-b border-border pb-3">
                            <h3 class="font-display text-xl font-semibold tracking-[-0.025em] text-fg">Leave this year</h3>
                        </header>
                        <div class="pt-4">
                            <p class="font-display text-4xl font-semibold leading-none tracking-[-0.03em] text-fg tabular">
                                {{ max(0, $leaveBalance['allowance'] - $leaveBalance['used']) }}
                                <span class="font-sans text-xs font-medium uppercase tracking-[0.14em] text-muted">days left</span>
                            </p>
                            <p class="mt-2 font-mono text-[10px] uppercase tracking-[0.14em] text-muted">
                                {{ $leaveBalance['used'] }} of {{ $leaveBalance['allowance'] }} used
                                @if ($leaveBalance['pending'] > 0) · {{ $leaveBalance['pending'] }} pending @endif
                            </p>

                            @php
                                $percent = $leaveBalance['allowance'] > 0
                                    ? min(100, (int) round($leaveBalance['used'] / $leaveBalance['allowance'] * 100))
                                    : 0;
                            @endphp
                            <div class="mt-4 h-1 w-full bg-subtle">
                                <div class="h-full bg-primary" style="width: {{ $percent }}%"></div>
                            </div>

                            <x-button :href="route('leave.index')" size="sm" variant="secondary" class="mt-4">Request leave</x-button>
                        </div>
                    </section>

                    <section>
                        <header class="border-b border-border pb-3">
                            <h3 class="font-display text-xl font-semibold tracking-[-0.025em] text-fg">Next shift</h3>
                        </header>
                        <div class="pt-4">
                            @if ($upcomingShift)
                                <p class="font-mono text-[12px] font-medium tabular text-fg">
                                    {{ $upcomingShift->starts_at->format('D j M · H:i') }}–{{ $upcomingShift->ends_at->format('H:i') }}
                                </p>
                                <p class="mt-1 font-mono text-[10px] uppercase tracking-[0.12em] text-muted">
                                    {{ $upcomingShift->department?->name ?? 'No department' }}
                                </p>
                            @else
                                <p class="text-sm text-muted">Nothing scheduled ahead.</p>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
        </div>

        {{-- Pending leave --}}
        <section>
            <header class="flex flex-wrap items-end justify-between gap-x-4 gap-y-2 border-b border-border pb-3">
                <h3 class="font-display text-xl font-semibold tracking-[-0.025em] text-fg">
                    {{ $actor->canManage() ? 'Pending leave' : 'Your pending requests' }}
                </h3>
                <x-button :href="route('leave.index')" size="sm" variant="ghost">View all →</x-button>
            </header>

            <div class="divide-y divide-border/70">
                @forelse ($pendingLeave as $leave)
                    <div class="flex items-baseline justify-between gap-4 py-3">
                        <div class="min-w-0">
                            <p class="text-[15px] font-medium text-fg">{{ $leave->user?->name }}</p>
                            <p class="mt-0.5 font-mono text-[10px] uppercase tracking-[0.12em] text-muted">
                                {{ $leave->leave_type }} ·
                                {{ $leave->starts_on->format('j M') }}
                                @if (! $leave->starts_on->equalTo($leave->ends_on))
                                    –{{ $leave->ends_on->format('j M') }}
                                @endif
                                · {{ $leave->days() }} {{ Str::plural('day', $leave->days()) }}
                            </p>
                        </div>
                        <x-badge variant="warning">Pending</x-badge>
                    </div>
                @empty
                    <p class="py-10 text-center text-sm text-muted">Nothing pending.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
