<x-layouts.app title="Audit log">
    <div class="space-y-5">

        <x-card>
            <form method="GET" action="{{ route('audit.index') }}"
                  class="flex flex-col gap-3 border-b border-zinc-100 pb-4 sm:flex-row sm:items-end">
                <x-select label="Action" name="action" class="sm:w-56">
                    <option value="">All actions</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                    @endforeach
                </x-select>

                <x-select label="Actor" name="user" class="sm:w-48">
                    <option value="">Anyone</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) ($filters['user'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                    @endforeach
                </x-select>

                <x-input label="From" name="from" type="date" :value="$filters['from'] ?? ''" />
                <x-input label="To" name="to" type="date" :value="$filters['to'] ?? ''" />

                <div class="flex gap-2">
                    <x-button type="submit" size="sm">Filter</x-button>
                    <x-button :href="route('audit.index')" variant="ghost" size="sm">Reset</x-button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500">
                            <th class="py-2 pr-4 font-medium">When</th>
                            <th class="py-2 pr-4 font-medium">Actor</th>
                            <th class="py-2 pr-4 font-medium">Action</th>
                            <th class="py-2 pr-4 font-medium">Subject</th>
                            <th class="py-2 font-medium">Changes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap py-2.5 pr-4 text-xs text-zinc-500">
                                    {{ $log->created_at->format('j M Y H:i') }}
                                </td>
                                <td class="py-2.5 pr-4 text-zinc-700">
                                    {{ $log->user?->name ?? 'System' }}
                                    <span class="block text-xs text-zinc-400">{{ $log->ip_address }}</span>
                                </td>
                                <td class="py-2.5 pr-4">
                                    <x-badge variant="outline">{{ $log->action }}</x-badge>
                                </td>
                                <td class="py-2.5 pr-4 text-xs text-zinc-500">
                                    @if ($log->auditable_type)
                                        {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-2.5 text-xs text-zinc-600">
                                    @if ($log->reason)
                                        <p class="text-zinc-500">{{ $log->reason }}</p>
                                    @endif

                                    @if ($log->new_values)
                                        <details>
                                            <summary class="cursor-pointer text-primary">New values</summary>
                                            <pre class="mt-1 max-w-md overflow-x-auto rounded bg-zinc-50 p-2 text-[11px]">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </details>
                                    @endif

                                    @if ($log->old_values)
                                        <details>
                                            <summary class="cursor-pointer text-zinc-500">Old values</summary>
                                            <pre class="mt-1 max-w-md overflow-x-auto rounded bg-zinc-50 p-2 text-[11px]">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-sm text-zinc-500">No audit entries match.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="mt-4">{{ $logs->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
