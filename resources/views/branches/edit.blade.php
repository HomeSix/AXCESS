<x-layouts.app title="Edit branch">
    <div class="mx-auto max-w-lg">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">Edit branch</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ $branch->name }} · {{ $branch->code }}</p>
            </div>

            @include('branches._form', ['branch' => $branch])
        </x-card>
    </div>
</x-layouts.app>
