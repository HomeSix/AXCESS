<x-layouts.app title="Staff">
    <div class="space-y-5">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm text-zinc-500">
                {{ $staff->total() }} {{ Str::plural('person', $staff->total()) }}
                @unless (auth()->user()->isAdmin())
                    in your branch
                @endunless
            </p>
            <x-button :href="route('staff.create')" size="sm">Add staff</x-button>
        </div>

        <x-card>
            <form method="GET" action="{{ route('staff.index') }}"
                  class="flex flex-col gap-3 border-b border-zinc-100 pb-4 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <x-input name="search" placeholder="Search name, email or employee no." :value="$filters['search'] ?? ''" />
                </div>

                <x-select name="role" class="sm:w-40">
                    <option value="">All roles</option>
                    @foreach (['staff', 'manager', 'admin'] as $role)
                        <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ ucfirst($role) }}</option>
                    @endforeach
                </x-select>

                <x-select name="status" class="sm:w-36">
                    <option value="">Any status</option>
                    @foreach (['active', 'inactive'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </x-select>

                @if (auth()->user()->isAdmin())
                    <x-select name="branch" class="sm:w-44">
                        <option value="">All branches</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) ($filters['branch'] ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </x-select>
                @endif

                <div class="flex gap-2">
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    <x-button :href="route('staff.index')" variant="ghost">Reset</x-button>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="mt-2 w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500">
                            <th class="py-2 pr-4 font-medium">Name</th>
                            <th class="py-2 pr-4 font-medium">Role</th>
                            <th class="py-2 pr-4 font-medium">Position</th>
                            <th class="py-2 pr-4 font-medium">Branch</th>
                            <th class="py-2 pr-4 font-medium">Status</th>
                            <th class="py-2 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($staff as $person)
                            <tr @class(['opacity-50' => $person->status !== 'active'])>
                                <td class="py-3 pr-4">
                                    <p class="font-medium text-zinc-900">{{ $person->name }}</p>
                                    <p class="text-xs text-zinc-500">{{ $person->email }}</p>
                                </td>
                                <td class="py-3 pr-4">
                                    <x-badge :variant="match ($person->role) {
                                        'admin' => 'default',
                                        'manager' => 'warning',
                                        default => 'secondary',
                                    }">{{ ucfirst($person->role) }}</x-badge>
                                </td>
                                <td class="py-3 pr-4 text-zinc-600">{{ $person->position?->name ?? '—' }}</td>
                                <td class="py-3 pr-4 text-zinc-600">{{ $person->branch?->name ?? '—' }}</td>
                                <td class="py-3 pr-4">
                                    <x-badge :variant="$person->status === 'active' ? 'success' : 'danger'">
                                        {{ ucfirst($person->status) }}
                                    </x-badge>
                                </td>
                                <td class="py-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <x-button :href="route('staff.edit', $person)" size="sm" variant="ghost">Edit</x-button>

                                        @unless (auth()->user()->is($person))
                                            <form method="POST" action="{{ route('staff.destroy', $person) }}"
                                                  onsubmit="return confirm('Remove {{ addslashes($person->name) }} from the directory?');">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" size="sm" variant="ghost"
                                                          class="text-red-600 hover:bg-red-50 hover:text-red-700">Delete</x-button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-sm text-zinc-500">
                                    No staff match these filters.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($staff->hasPages())
                <div class="mt-4">{{ $staff->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
