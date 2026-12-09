<x-layouts.app title="Reports">
    <div class="space-y-5">

        {{-- Filters --}}
        <x-card>
            <form method="GET" action="{{ route('reports.index') }}"
                  class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @if ($actor->isAdmin())
                    <x-select label="Branch" name="branch" class="sm:w-44">
                        @foreach ($branches as $option)
                            <option value="{{ $option->id }}" @selected($option->id === $branch->id)>{{ $option->name }}</option>
                        @endforeach
                    </x-select>
                @else
                    <div class="sm:w-44">
                        <p class="mb-1.5 text-sm font-medium text-zinc-900">Branch</p>
                        <p class="rounded-md border border-zinc-200 bg-zinc-50 px-3 py-2 text-sm text-zinc-600">{{ $branch->name }}</p>
                    </div>
                @endif

                <x-input label="From" name="from" type="date" :value="$from->toDateString()" />
                <x-input label="To" name="to" type="date" :value="$to->toDateString()" />

                <x-button type="submit" size="sm">Apply</x-button>
            </form>
        </x-card>

        {{-- Totals --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                ['Shifts', $totals['shifts']],
                ['Scheduled', $hours($totals['scheduled_minutes'])],
                ['Worked', $hours($totals['worked_minutes'])],
                ['Overtime', $hours($totals['overtime_minutes'])],
                ['Leave days', $totals['leave_days']],
            ] as [$label, $value])
                <x-card>
                    <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-semibold text-zinc-900">{{ $value }}</p>
                </x-card>
            @endforeach
        </div>

        {{-- Per staff --}}
        <x-card title="Hours by staff" description="{{ $from->format('j M Y') }} – {{ $to->format('j M Y') }}">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500">
                            <th class="py-2 pr-4 font-medium">Staff</th>
                            <th class="py-2 pr-4 font-medium">Position</th>
                            <th class="py-2 pr-4 text-right font-medium">Shifts</th>
                            <th class="py-2 pr-4 text-right font-medium">Scheduled</th>
                            <th class="py-2 pr-4 text-right font-medium">Worked</th>
                            <th class="py-2 pr-4 text-right font-medium">Overtime</th>
                            <th class="py-2 pr-4 text-right font-medium">Leave</th>
                            <th class="py-2 text-right font-medium">Left (yr)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($rows as $row)
                            <tr>
                                <td class="py-3 pr-4 font-medium text-zinc-900">{{ $row['user']->name }}</td>
                                <td class="py-3 pr-4 text-zinc-600">{{ $row['user']->position?->name ?? '—' }}</td>
                                <td class="py-3 pr-4 text-right text-zinc-600">{{ $row['shifts'] }}</td>
                                <td class="py-3 pr-4 text-right text-zinc-600">{{ $hours($row['scheduled_minutes']) }}</td>
                                <td class="py-3 pr-4 text-right font-medium text-zinc-900">{{ $hours($row['worked_minutes']) }}</td>
                                <td class="py-3 pr-4 text-right {{ $row['overtime_minutes'] > 0 ? 'text-amber-700' : 'text-zinc-500' }}">
                                    {{ $hours($row['overtime_minutes']) }}
                                </td>
                                <td class="py-3 pr-4 text-right text-zinc-600">{{ $row['leave_days'] }} d</td>
                                <td class="py-3 text-right text-zinc-500">{{ $row['leave_left'] }} d</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-sm text-zinc-500">
                                    No shifts or approved leave in this range.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Coverage gaps --}}
            <x-card title="Coverage gaps" description="Completed days in this range only.">
                @if (empty($coverageDays))
                    <x-badge variant="success">Every completed day was fully covered</x-badge>
                @else
                    <div class="max-h-80 space-y-1.5 overflow-y-auto pr-1">
                        @foreach ($coverageDays as $day)
                            <div class="rounded-md border border-red-100 bg-red-50/60 px-3 py-2">
                                <p class="text-xs font-semibold text-red-800">
                                    {{ $day['date']->format('D j M') }} · {{ $day['gaps'] }} gap{{ $day['gaps'] === 1 ? '' : 's' }}
                                </p>
                                <p class="mt-0.5 text-xs text-red-700">{{ $day['sample'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            {{-- Leave by type --}}
            <x-card title="Approved leave by type">
                <div class="divide-y divide-zinc-100">
                    @forelse ($leaveByType as $type)
                        <div class="flex items-center justify-between py-2.5">
                            <span class="text-sm capitalize text-zinc-700">{{ $type['type'] }}</span>
                            <span class="text-sm text-zinc-600">
                                {{ $type['requests'] }} {{ Str::plural('request', $type['requests']) }}
                                · <span class="font-medium text-zinc-900">{{ $type['days'] }} d</span>
                            </span>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-zinc-500">No approved leave in this range.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    </div>
</x-layouts.app>
