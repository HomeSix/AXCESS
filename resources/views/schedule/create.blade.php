<x-layouts.app title="Schedule shift">
    <div class="mx-auto max-w-2xl">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">Schedule a shift</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ $branch->name }}</p>
            </div>

            @include('schedule._form')
        </x-card>
    </div>
</x-layouts.app>
