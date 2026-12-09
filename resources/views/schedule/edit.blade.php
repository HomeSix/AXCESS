<x-layouts.app title="Edit shift">
    <div class="mx-auto max-w-2xl">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">Edit shift</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    {{ $shift->user?->name }} · {{ $shift->starts_at->format('j M Y H:i') }}
                </p>
            </div>

            @include('schedule._form')
        </x-card>
    </div>
</x-layouts.app>
