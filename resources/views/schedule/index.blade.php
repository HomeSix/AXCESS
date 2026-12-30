<x-layouts.app :title="$actor->role === 'staff' ? 'My schedule' : ($mode === 'standby' ? 'Standby schedule' : 'Schedule')">
    <div class="space-y-4">
        @include('schedule._toolbar')

        @if ($mode === 'schedule' && $canEdit && $coverNeeded->isNotEmpty())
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
            @if ($mode === 'standby')
                @if ($view === 'month')
                    @include('schedule._standby_month')
                @else
                    @include('schedule._standby_week')
                @endif
            @elseif ($view === 'month')
                @include('schedule._month')
            @else
                @include('schedule._roster')
            @endif
        </div>

        @if ($mode === 'schedule' && $view === 'week' && $shifts->isEmpty())
            <p class="text-center text-sm text-zinc-500">No shifts in this week.</p>
        @endif
    </div>
</x-layouts.app>
