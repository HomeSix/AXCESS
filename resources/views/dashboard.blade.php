<x-layouts.app title="Dashboard">
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-2xl font-extrabold tracking-tight text-fg">
                    {{ $actor->role === 'staff' ? 'Your day' : 'Today at '.$branch->name }}
                </h2>
                <p class="mt-1 text-sm text-muted">
                    {{ now()->format('l, j F Y') }}
                    @unless ($actor->isAdmin()) · {{ $branch->name }} @endunless
                </p>
            </div>

            @if ($actor->isAdmin())
                <form method="GET" action="{{ route('dashboard') }}">
                    <x-select name="branch" class="w-44" onchange="this.form.submit()">
                        @foreach ($branches as $option)
                            <option value="{{ $option->id }}" @selected($option->id === $branch->id)>{{ $option->name }}</option>
                        @endforeach
                    </x-select>
                </form>
            @endif
        </div>

        {{-- Stats --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $cards = $actor->role === 'staff'
                    ? [
                        ['users', 'primary', 'Your shifts today', $stats['shifts_today'], 'Scheduled for you'],
                        ['leave', 'accent', 'Pending requests', $stats['pending_leave'], 'Awaiting review'],
                        ['clock', 'primary', 'Standby today', $stats['standby_today'], 'On-call cover'],
                        ['calendar', 'accent', 'Branch shifts', $stats['shifts_today'], 'Across the team'],
                    ]
                    : [
                        ['users', 'primary', 'Active staff', $stats['active_staff'], 'In this branch'],
                        ['calendar', 'accent', 'Shifts today', $stats['shifts_today'], 'Scheduled'],
                        ['leave', 'primary', 'Pending leave', $stats['pending_leave'], 'Needs review'],
                        ['clock', 'accent', 'Standby today', $stats['standby_today'], 'On-call cover'],
                    ];
            @endphp

            @foreach ($cards as [$icon, $tone, $label, $value, $hint])
                <x-card class="relative overflow-hidden">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-muted">{{ $label }}</p>
                            <p class="mt-2 font-display text-3xl font-extrabold tracking-tight text-fg">{{ $value }}</p>
                            <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
                        </div>
                        <span @class([
                            'flex h-10 w-10 items-center justify-center rounded-lg',
                            'bg-primary/12 text-primary' => $tone === 'primary',
                            'bg-accent/12 text-accent' => $tone === 'accent',
                        ])>
                            <x-icon :name="$icon" class="h-5 w-5" />
                        </span>
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Today's shifts --}}
            <x-card :title="$actor->role === 'staff' ? 'Your shifts today' : 'Team shifts today'">
                <x-slot:header>
                    <x-button :href="route('schedule.index')" size="sm" variant="ghost">Open schedule</x-button>
                </x-slot:header>

                <div class="divide-y divide-border">
                    @forelse ($shiftsToday as $shift)
                        <div class="flex items-center gap-3 py-3">
                            @php
                                $slug = $shift->user?->position?->slug;
                                $dot = match ($slug) {
                                    'doctor' => 'bg-accent',
                                    'nurse' => 'bg-primary',
                                    default => 'bg-muted',
                                };
                            @endphp
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $dot }}"></span>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-fg">
                                    {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }}
                                    @if ($shift->isOvernight())
                                        <span class="text-xs font-medium text-amber-600 dark:text-amber-300">+1</span>
                                    @endif
                                </p>
                                <p class="truncate text-xs text-muted">
                                    {{ $shift->user?->name }}
                                    @if ($shift->user?->position) · {{ $shift->user->position->name }} @endif
                                    @if ($shift->department) · {{ $shift->department->name }} @endif
                                </p>
                            </div>

                            @if ($shift->breaks->isNotEmpty())
                                <span class="shrink-0 rounded-full bg-subtle px-2 py-0.5 text-[11px] text-muted">
                                    {{ $shift->breaks->first()->starts_at->format('H:i') }}–{{ $shift->breaks->first()->ends_at->format('H:i') }}
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-muted">
                            {{ $actor->role === 'staff' ? 'You have no shift today.' : 'No shifts scheduled today.' }}
                        </p>
                    @endforelse
                </div>
            </x-card>

            {{-- Right column --}}
            <div class="space-y-6">
                @if ($leaveBalance)
                    <x-card title="Leave this year">
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="font-display text-3xl font-extrabold tracking-tight text-fg">
                                    {{ max(0, $leaveBalance['allowance'] - $leaveBalance['used']) }}
                                    <span class="text-sm font-semibold text-muted">days left</span>
                                </p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $leaveBalance['used'] }} of {{ $leaveBalance['allowance'] }} used
                                    @if ($leaveBalance['pending'] > 0)
                                        · {{ $leaveBalance['pending'] }} pending
                                    @endif
                                </p>
                            </div>
                            <x-button :href="route('leave.index')" size="sm" variant="outline">Request leave</x-button>
                        </div>

                        @php
                            $percent = $leaveBalance['allowance'] > 0
                                ? min(100, (int) round($leaveBalance['used'] / $leaveBalance['allowance'] * 100))
                                : 0;
                        @endphp
                        <div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-subtle">
                            <div class="h-full rounded-full bg-primary" style="width: {{ $percent }}%"></div>
                        </div>
                    </x-card>

                    <x-card title="Next shift">
                        @if ($upcomingShift)
                            <p class="text-sm font-semibold text-fg">
                                {{ $upcomingShift->starts_at->format('l j M, H:i') }}
                                – {{ $upcomingShift->ends_at->format('H:i') }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ $upcomingShift->department?->name ?? 'No department' }}
                            </p>
                        @else
                            <p class="text-sm text-muted">Nothing scheduled ahead.</p>
                        @endif
                    </x-card>
                @endif

                @if ($coverage)
                    <x-card title="Coverage status">
                        <x-slot:header>
                            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                                @if ($actor->isAdmin())
                                    <input type="hidden" name="branch" value="{{ $branch->id }}">
                                @endif
                                <input type="date" name="coverage_date" value="{{ $coverageDate->toDateString() }}"
                                       onchange="this.form.submit()"
                                       class="rounded-md border border-border bg-card px-2 py-1 text-xs text-fg shadow-sm focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15">
                            </form>
                        </x-slot:header>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($coverage['ok'])
                                <x-badge variant="success">
                                    <x-icon name="check" class="h-3 w-3" /> Coverage OK
                                </x-badge>
                            @else
                                <x-badge variant="danger">{{ count($coverage['violations']) }} gap{{ count($coverage['violations']) === 1 ? '' : 's' }}</x-badge>
                            @endif

                            <span class="text-xs text-muted">
                                {{ count($coverage['slots']) }} slots on {{ $coverageDate->format('j M') }}
                            </span>
                        </div>

                        @if (! $coverage['ok'])
                            <div class="mt-3 max-h-64 space-y-1.5 overflow-y-auto pr-1">
                                @foreach ($coverage['violations'] as $slot)
                                    <div class="rounded-md border border-danger/20 bg-danger/8 px-2.5 py-2">
                                        <p class="text-xs font-semibold text-danger">{{ $slot['time']->format('H:i') }}</p>
                                        @foreach ($slot['messages'] as $message)
                                            <p class="text-xs text-danger/90">{{ $message }}</p>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-card>
                @endif
            </div>
        </div>

        {{-- Pending leave --}}
        <x-card :title="$actor->canManage() ? 'Pending leave' : 'Your pending requests'">
            <x-slot:header>
                <x-button :href="route('leave.index')" size="sm" variant="ghost">View all</x-button>
            </x-slot:header>

            <div class="divide-y divide-border">
                @forelse ($pendingLeave as $leave)
                    <div class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-fg">{{ $leave->user?->name }}</p>
                            <p class="text-xs capitalize text-muted">
                                {{ $leave->leave_type }} · {{ $leave->starts_on->format('j M') }}
                                @if (! $leave->starts_on->equalTo($leave->ends_on))
                                    – {{ $leave->ends_on->format('j M') }}
                                @endif
                                · {{ $leave->days() }} {{ Str::plural('day', $leave->days()) }}
                            </p>
                        </div>
                        <x-badge variant="warning">Pending</x-badge>
                    </div>
                @empty
                    <p class="py-8 text-center text-sm text-muted">Nothing pending.</p>
                @endforelse
            </div>
        </x-card>
    </div>
</x-layouts.app>
