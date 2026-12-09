<x-layouts.app title="Dashboard">
    <div class="mx-auto max-w-5xl">
        <x-card title="Dashboard" description="The operational dashboard lands in Phase 9.">
            <p class="text-sm text-zinc-500">
                Signed in as <span class="font-medium text-zinc-700">{{ auth()->user()->name }}</span>
                — data layer and authentication are ready.
            </p>
        </x-card>
    </div>
</x-layouts.app>
