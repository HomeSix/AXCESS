<x-layouts.app title="Dashboard">
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight">
                    {{ $actor->role === 'staff' ? 'Your day' : 'Today at '.$branch->name }}
                </h2>
                <p class="mt-1 text-sm text-zinc-500">
                    {{ now()->format('l, j F Y') }}
                    @unless ($actor->isAdmin()) · {{ $branch->name }} @endunless
                </p>
            </div>

            @if ($actor->isAdmin())
                <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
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
            <x-card>
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">
                    {{ $actor->role === 'staff' ? 'Your shifts today' : 'Active staff' }}
                </p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900">
                    {{ $actor->role === 'staff' ? $stats['shifts_today'] : $stats['active_staff'] }}
                </p>
            </x-card>

            <x-card>
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">Shifts today</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900">{{ $stats['shifts_today'] }}</p>
            </x-card>

            <x-card>
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">Pending leave</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900">{{ $stats['pending_leave'] }}</p>
            </x-card>

            <x-card>
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">Standby today</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900">{{ $stats['standby_today'] }}</p>
            </x-card>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Today's shifts --}}
            <x-card :title="$actor->role === 'staff' ? 'Your shifts today' : 'Team shifts today'">
                <x-slot:header>
                    <x-button :href="route('schedule.index')" size="sm" variant="ghost">Open schedule</x-button>
                </x-slot:header>

                <div class="divide-y divide-zinc-100">
                    @forelse ($shiftsToday as $shift)
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-zinc-900">
                                    {{ $shift->starts_at->format('H:i') }}–{{ $shift->ends_at->format('H:i') }}
                                    @if ($shift->isOvernight())
                                        <span class="text-xs font-normal text-amber-600">+1</span>
                                    @endif
                                </p>
                                <p class="truncate text-xs text-zinc-500">
                                    {{ $shift->user?->name }}
                                    @if ($shift->user?->position) · {{ $shift->user->position->name }} @endif
                                    @if ($shift->department) · {{ $shift->department->name }} @endif
                                </p>
                            </div>

                            @if ($shift->breaks->isNotEmpty())
                                <span class="shrink-0 text-xs text-zinc-400">
                                    Break {{ $shift->breaks->first()->starts_at->format('H:i') }}–{{ $shift->breaks->first()->ends_at->format('H:i') }}
                                </span>
                            @endif
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-zinc-500">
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
                                <p class="text-2xl font-semibold text-zinc-900">
                                    {{ max(0, $leaveBalance['allowance'] - $leaveBalance['used']) }}
                                    <span class="text-sm font-normal text-zinc-500">days left</span>
                                </p>
                                <p class="mt-1 text-xs text-zinc-500">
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
                        <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-zinc-100">
                            <div class="h-full rounded-full bg-primary" style="width: {{ $percent }}%"></div>
                        </div>
                    </x-card>

                    <x-card title="Next shift">
                        @if ($upcomingShift)
                            <p class="text-sm font-medium text-zinc-900">
                                {{ $upcomingShift->starts_at->format('l j M, H:i') }}
                                – {{ $upcomingShift->ends_at->format('H:i') }}
                            </p>
                            <p class="mt-0.5 text-xs text-zinc-500">
                                {{ $upcomingShift->department?->name ?? 'No department' }}
                            </p>
                        @else
                            <p class="text-sm text-zinc-500">Nothing scheduled ahead.</p>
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
                                       class="rounded-md border border-zinc-300 px-2 py-1 text-xs shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            </form>
                        </x-slot:header>

                        <div class="flex items-center gap-2">
                            @if ($coverage['ok'])
                                <x-badge variant="success">Coverage OK</x-badge>
                            @else
                                <x-badge variant="danger">{{ count($coverage['violations']) }} gap{{ count($coverage['violations']) === 1 ? '' : 's' }}</x-badge>
                            @endif

                            <span class="text-xs text-zinc-500">
                                {{ count($coverage['slots']) }} slots on {{ $coverageDate->format('j M') }}
                            </span>
                        </div>

                        @if (! $coverage['ok'])
                            <div class="mt-3 max-h-64 space-y-1 overflow-y-auto pr-1">
                                @foreach ($coverage['violations'] as $slot)
                                    <div class="rounded-md border border-red-100 bg-red-50/60 px-2.5 py-1.5">
                                        <p class="text-xs font-medium text-red-800">{{ $slot['time']->format('H:i') }}</p>
                                        @foreach ($slot['messages'] as $message)
                                            <p class="text-xs text-red-700">{{ $message }}</p>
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

            <div class="divide-y divide-zinc-100">
                @forelse ($pendingLeave as $leave)
                    <div class="flex items-center justify-between gap-3 py-2.5">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-zinc-900">{{ $leave->user?->name }}</p>
                            <p class="text-xs capitalize text-zinc-500">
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
                    <p class="py-6 text-center text-sm text-zinc-500">Nothing pending.</p>
                @endforelse
            </div>
        </x-card>
    </div>
</x-layouts.app>
