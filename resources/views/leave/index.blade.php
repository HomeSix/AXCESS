<x-layouts.app title="Leave">
    <div class="space-y-5">

        @if ($actor->canManage())
            <div class="flex items-center justify-between">
                <p class="text-sm text-zinc-500">
                    {{ $requests->total() }} {{ Str::plural('request', $requests->total()) }}
                    @unless ($actor->isAdmin()) in your branch @endunless
                </p>
                @if ($pendingCount > 0)
                    <x-badge variant="warning">{{ $pendingCount }} pending</x-badge>
                @endif
            </div>
        @endif

        {{-- Request form --}}
        <x-card title="Request leave" description="Submit a request; your manager will review it.">
            <form method="POST" action="{{ route('leave.store') }}" class="space-y-4">
                @csrf

                @if ($errors->any())
                    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-select label="Type" name="leave_type" :error="$errors->first('leave_type')">
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('leave_type') === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </x-select>

                    <x-input label="From" name="starts_on" type="date" :value="old('starts_on')" required
                             :error="$errors->first('starts_on')" />

                    <x-input label="To" name="ends_on" type="date" :value="old('ends_on')" required
                             :error="$errors->first('ends_on')" />
                </div>

                <div>
                    <label for="reason" class="mb-1.5 block text-sm font-medium text-zinc-900">Reason</label>
                    <textarea name="reason" id="reason" rows="2" required
                              class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ old('reason') }}</textarea>
                    @error('reason')<p class="mt-1 text-sm text-destructive">{{ $message }}</p>@enderror
                </div>

                <x-button type="submit" size="sm">Submit request</x-button>
            </form>
        </x-card>

        {{-- Requests --}}
        <x-card>
            <form method="GET" action="{{ route('leave.index') }}"
                  class="mb-4 flex items-center gap-2 border-b border-zinc-100 pb-4">
                <x-select name="status" class="w-44">
                    <option value="">All statuses</option>
                    @foreach (['pending', 'approved', 'rejected', 'cancelled'] as $option)
                        <option value="{{ $option }}" @selected($status === $option)>{{ ucfirst($option) }}</option>
                    @endforeach
                </x-select>
                <x-button type="submit" variant="secondary" size="sm">Filter</x-button>
                <x-button :href="route('leave.index')" variant="ghost" size="sm">Reset</x-button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500">
                            @if ($actor->canManage())
                                <th class="py-2 pr-4 font-medium">Staff</th>
                            @endif
                            <th class="py-2 pr-4 font-medium">Type</th>
                            <th class="py-2 pr-4 font-medium">Dates</th>
                            <th class="py-2 pr-4 font-medium">Days</th>
                            <th class="py-2 pr-4 font-medium">Status</th>
                            <th class="py-2 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($requests as $leave)
                            <tr>
                                @if ($actor->canManage())
                                    <td class="py-3 pr-4">
                                        <p class="font-medium text-zinc-900">{{ $leave->user?->name }}</p>
                                        <p class="text-xs text-zinc-500">{{ $leave->user?->position?->name }}</p>
                                    </td>
                                @endif
                                <td class="py-3 pr-4 capitalize text-zinc-600">{{ $leave->leave_type }}</td>
                                <td class="py-3 pr-4 text-zinc-600">
                                    {{ $leave->starts_on->format('j M Y') }}
                                    @if (! $leave->starts_on->equalTo($leave->ends_on))
                                        – {{ $leave->ends_on->format('j M Y') }}
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-zinc-600">{{ $leave->days() }}</td>
                                <td class="py-3 pr-4">
                                    <x-badge :variant="match ($leave->status) {
                                        'approved' => 'success',
                                        'rejected' => 'danger',
                                        'cancelled' => 'secondary',
                                        default => 'warning',
                                    }">{{ ucfirst($leave->status) }}</x-badge>
                                </td>
                                <td class="py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($leave->isPending())
                                            @if ($actor->canManage())
                                                <form method="POST" action="{{ route('leave.approve', $leave) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-button type="submit" size="sm" variant="ghost"
                                                              class="text-emerald-700 hover:bg-emerald-50">Approve</x-button>
                                                </form>
                                                <form method="POST" action="{{ route('leave.reject', $leave) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-button type="submit" size="sm" variant="ghost"
                                                              class="text-red-600 hover:bg-red-50">Reject</x-button>
                                                </form>
                                            @endif

                                            @if ($actor->isAdmin() || $actor->is($leave->user) || ($actor->isManager() && (int) $leave->user?->branch_id === (int) $actor->branch_id))
                                                <form method="POST" action="{{ route('leave.cancel', $leave) }}"
                                                      onsubmit="return confirm('Cancel this leave request?');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-button type="submit" size="sm" variant="ghost">Cancel</x-button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-xs text-zinc-400">
                                                {{ $leave->reviewer?->name ?? '—' }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($leave->manager_notes)
                                        <p class="mt-1 max-w-xs text-right text-xs text-zinc-500">{{ $leave->manager_notes }}</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-sm text-zinc-500">No leave requests yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($requests->hasPages())
                <div class="mt-4">{{ $requests->links() }}</div>
            @endif
        </x-card>
    </div>
</x-layouts.app>
