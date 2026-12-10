<x-layouts.app title="Standby">
    <div class="space-y-5">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2">
                <p class="text-sm text-zinc-500">{{ $duties->total() }} {{ Str::plural('duty', $duties->total()) }}</p>
                <span class="rounded-md bg-zinc-100 px-2.5 py-1 text-xs font-medium text-zinc-600">{{ $branch->name }}</span>
            </div>

            <div class="flex items-center gap-2">
                @if ($actor->isAdmin())
                    <form method="GET" action="{{ route('standby.index') }}">
                        <x-select name="branch" class="w-44" onchange="this.form.submit()">
                            @foreach ($branches as $option)
                                <option value="{{ $option->id }}" @selected($option->id === $branch->id)>{{ $option->name }}</option>
                            @endforeach
                        </x-select>
                    </form>
                @endif

                <x-button :href="route('standby.create', ['branch' => $branch->id])" size="sm">Add duty</x-button>
            </div>
        </div>

        <x-card>
            <form method="GET" action="{{ route('standby.index') }}"
                  class="mb-4 flex flex-col gap-3 border-b border-zinc-100 pb-4 sm:flex-row sm:items-end">
                @if ($actor->isAdmin())
                    <input type="hidden" name="branch" value="{{ $branch->id }}">
                @endif

                <x-select name="status" class="sm:w-40">
                    <option value="">Any status</option>
                    @foreach (['scheduled', 'completed', 'cancelled'] as $option)
                        <option value="{{ $option }}" @selected(($filters['status'] ?? '') === $option)>{{ ucfirst($option) }}</option>
                    @endforeach
                </x-select>

                <x-input name="from" type="date" label="From" :value="$filters['from'] ?? ''" />
                <x-input name="to" type="date" label="To" :value="$filters['to'] ?? ''" />

                <div class="flex gap-2">
                    <x-button type="submit" variant="secondary" size="sm">Filter</x-button>
                    <x-button :href="route('standby.index', ['branch' => $branch->id])" variant="ghost" size="sm">Reset</x-button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500">
                            <th class="py-2 pr-4 font-medium">Date</th>
                            <th class="py-2 pr-4 font-medium">Staff</th>
                            <th class="py-2 pr-4 font-medium">Department</th>
                            <th class="py-2 pr-4 font-medium">Time</th>
                            <th class="py-2 pr-4 font-medium">Status</th>
                            <th class="py-2 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($duties as $duty)
                            <tr>
                                <td class="py-3 pr-4 text-zinc-700">
                                    {{ $duty->duty_date->format('D j M Y') }}
                                </td>
                                <td class="py-3 pr-4">
                                    <p class="font-medium text-zinc-900">{{ $duty->user?->name }}</p>
                                    <p class="text-xs text-zinc-500">{{ $duty->user?->position?->name }}</p>
                                </td>
                                <td class="py-3 pr-4 text-zinc-600">{{ $duty->department?->name ?? '—' }}</td>
                                <td class="py-3 pr-4 text-zinc-600">
                                    @if ($duty->starts_at && $duty->ends_at)
                                        {{ $duty->starts_at->format('H:i') }}–{{ $duty->ends_at->format('H:i') }}
                                    @else
                                        <span class="text-zinc-400">All day</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4">
                                    <x-badge :variant="match ($duty->status) {
                                        'completed' => 'success',
                                        'cancelled' => 'danger',
                                        default => 'secondary',
                                    }">{{ ucfirst($duty->status) }}</x-badge>
                                </td>
                                <td class="py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-button :href="route('standby.edit', $duty)" size="sm" variant="ghost">Edit</x-button>
                                        <form method="POST" action="{{ route('standby.destroy', $duty) }}"
                                              onsubmit="return confirm('Delete this standby duty?');">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" size="sm" variant="ghost"
                                                      class="text-red-600 hover:bg-red-50 hover:text-red-700">Delete</x-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-sm text-zinc-500">No standby duties yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($duties->hasPages())
                <div class="mt-4">{{ $duties->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
