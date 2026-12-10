<x-layouts.app title="Add standby">
    <div class="mx-auto max-w-2xl">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">Add standby duty</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ $branch->name }}</p>
            </div>

            @include('standby._form')
        </x-card>
    </div>
</x-layouts.app>
