<x-layouts.app title="Dashboard">
    <div class="mx-auto max-w-3xl space-y-6">

        <x-card title="Dashboard" description="The operational dashboard lands in Phase 9.">
            <p class="text-sm text-zinc-500">
                Signed in as <span class="font-medium text-zinc-700">{{ auth()->user()->name }}</span>
                — data layer and authentication are ready.
            </p>
        </x-card>

        @if (auth()->user()->isAdmin())
            <x-card title="Branches" description="Every branch is provisioned automatically when created.">
                <x-slot:header>
                    <x-button :href="route('branches.create')" size="sm" variant="outline">Add branch</x-button>
                </x-slot:header>

                <div class="divide-y divide-zinc-100">
                    @foreach ($branches as $branch)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-zinc-900">
                                    {{ $branch->name }}
                                    <span class="ml-1 text-xs font-normal text-zinc-400">{{ $branch->code }}</span>
                                </p>
                                <p class="mt-0.5 truncate text-xs text-zinc-500">{{ $branch->address ?? 'No address set' }}</p>
                                <p class="text-xs text-zinc-500">
                                    {{ $branch->is_24_hours ? 'Open 24 hours' : substr((string) $branch->opens_at, 0, 5).' – '.substr((string) $branch->closes_at, 0, 5) }}
                                    · {{ $branch->users_count }} staff · {{ $branch->departments_count }} dept
                                </p>
                            </div>
                            <x-button :href="route('branches.edit', $branch)" size="sm" variant="ghost">Edit</x-button>
                        </div>
                    @endforeach
                </div>
            </x-card>
        @endif

    </div>
</x-layouts.app>
