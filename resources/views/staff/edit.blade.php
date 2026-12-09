<x-layouts.app title="Edit staff">
    <div class="mx-auto max-w-2xl">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">Edit {{ $staff->name }}</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ $staff->email }}</p>
            </div>

            @include('staff._form')
        </x-card>
    </div>
</x-layouts.app>
