<x-layouts.app title="Edit standby">
    <div class="mx-auto max-w-2xl">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">Edit standby duty</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ $duty->user?->name }} · {{ $duty->duty_date->format('j M Y') }}</p>
            </div>

            @include('standby._form')
        </x-card>
    </div>
</x-layouts.app>
