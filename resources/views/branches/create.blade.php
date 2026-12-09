<x-layouts.app title="New branch">
    <div class="mx-auto max-w-lg">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">New branch</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    A new branch is provisioned automatically with a General Medicine department,
                    Doctor/Nurse requirements and Morning/Evening/Night templates.
                </p>
            </div>

            @include('branches._form', ['branch' => $branch])
        </x-card>
    </div>
</x-layouts.app>
