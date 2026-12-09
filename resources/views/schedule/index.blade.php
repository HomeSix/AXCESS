<x-layouts.app :title="$actor->role === 'staff' ? 'My schedule' : 'Schedule'">
    <div class="space-y-4">
        @include('schedule._toolbar')

        <div class="pt-4">
            @if ($view === 'month')
                @include('schedule._month')
            @else
                @include('schedule._week')
            @endif
        </div>

        @if ($view === 'week' && $shifts->isEmpty())
            <p class="text-center text-sm text-zinc-500">No shifts in this week.</p>
        @endif
    </div>
</x-layouts.app>
