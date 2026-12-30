<x-layouts.app :title="$actor->role === 'staff' ? 'My schedule' : 'Schedule'">
    <div class="space-y-4">
        @include('schedule._toolbar')

        @if ($canEdit && $coverNeeded->isNotEmpty())
            <x-card title="Cover needed"
                    description="Approved leave removed these shifts from the roster. Assign another staff member to cover them.">
                <ul class="divide-y divide-border/60">
                    @foreach ($coverNeeded as $coverShift)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-fg">
                                    {{ $coverShift->user?->name }}
                                    <span class="text-xs font-normal text-muted">· {{ $coverShift->user?->position?->name ?? 'No position' }}</span>
                                </p>
                                <p class="mt-0.5 font-mono text-[10px] uppercase tracking-[0.1em] text-muted tabular">
                                    {{ $coverShift->starts_at->format('D j M') }} · {{ $coverShift->starts_at->format('H:i') }}–{{ $coverShift->ends_at->format('H:i') }}
                                    @if ($coverShift->department) · {{ $coverShift->department->name }} @endif
                                </p>
                            </div>
                            <x-button :href="route('schedule.reassign', $coverShift)" size="sm">Assign replacement</x-button>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        <div class="pt-4">
            @if ($view === 'month')
                @include('schedule._month')
            @else
                @include('schedule._roster')
            @endif
        </div>

        @if ($view === 'week' && $shifts->isEmpty())
            <p class="text-center text-sm text-zinc-500">No shifts in this week.</p>
        @endif

        @if ($standby->isNotEmpty())
            <x-card title="Standby" description="On-call duties in this period (not counted as working coverage).">
                <div class="divide-y divide-zinc-100">
                    @foreach ($standby as $duty)
                        <div class="flex items-center justify-between gap-3 py-2">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-zinc-900">
                                    {{ $duty->user?->name }}
                                    <span class="text-xs font-normal text-zinc-400">· {{ $duty->user?->position?->name }}</span>
                                </p>
                                <p class="text-xs text-zinc-500">
                                    {{ $duty->duty_date->format('D j M') }}
                                    @if ($duty->starts_at && $duty->ends_at)
                                        · {{ $duty->starts_at->format('H:i') }}–{{ $duty->ends_at->format('H:i') }}
                                    @else
                                        · all day
                                    @endif
                                    @if ($duty->department) · {{ $duty->department->name }} @endif
                                </p>
                            </div>
                            <x-badge variant="secondary">On call</x-badge>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif
    </div>
</x-layouts.app>
