<x-layouts.app title="Add staff">
    <div class="mx-auto max-w-2xl">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">Add staff</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    @if (auth()->user()->isAdmin())
                        Create an account for any role and branch.
                    @else
                        Create a staff account in your branch.
                    @endif
                </p>
            </div>

            @include('staff._form')
        </x-card>
    </div>
</x-layouts.app>
