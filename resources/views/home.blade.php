<x-layouts.app title="Foundation">
    <div class="mx-auto max-w-5xl space-y-6">

        {{-- Status header --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight">Foundation ready</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    Laravel {{ app()->version() }} · {{ config('app.timezone') }} · {{ config('database.default') }}
                </p>
            </div>
            <x-badge variant="success">Phase 0</x-badge>
        </div>

        {{-- Verified facts --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <x-card>
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">Framework</p>
                <p class="mt-1 text-xl font-semibold text-zinc-900">Laravel 12</p>
                <p class="mt-0.5 text-xs text-zinc-500">PHP {{ PHP_VERSION }}</p>
            </x-card>

            <x-card>
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">Database</p>
                <p class="mt-1 text-xl font-semibold text-zinc-900">{{ config('database.connections.' . config('database.default') . '.database') }}</p>
                <p class="mt-0.5 text-xs text-zinc-500">{{ config('database.default') }} · {{ config('database.connections.' . config('database.default') . '.host') }}</p>
            </x-card>

            <x-card>
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">Tests</p>
                <p class="mt-1 text-xl font-semibold text-zinc-900">SQLite :memory:</p>
                <p class="mt-0.5 text-xs text-zinc-500">Isolated from dev data</p>
            </x-card>
        </div>

        {{-- Design system preview --}}
        <x-card title="Design system"
                description="shadcn-style tokens on Tailwind CDN — reused by every later screen.">
            <div class="space-y-6">
                <div>
                    <p class="mb-2 text-xs font-medium uppercase tracking-wide text-zinc-500">Buttons</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-button>Primary</x-button>
                        <x-button variant="secondary">Secondary</x-button>
                        <x-button variant="outline">Outline</x-button>
                        <x-button variant="ghost">Ghost</x-button>
                        <x-button variant="destructive">Delete</x-button>
                        <x-button variant="outline" size="sm">Small</x-button>
                    </div>
                </div>

                <div>
                    <p class="mb-2 text-xs font-medium uppercase tracking-wide text-zinc-500">Badges</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge>Default</x-badge>
                        <x-badge variant="secondary">Secondary</x-badge>
                        <x-badge variant="success">Approved</x-badge>
                        <x-badge variant="warning">Pending</x-badge>
                        <x-badge variant="danger">Rejected</x-badge>
                        <x-badge variant="outline">Outline</x-badge>
                    </div>
                </div>

                <div class="max-w-sm">
                    <p class="mb-2 text-xs font-medium uppercase tracking-wide text-zinc-500">Input</p>
                    <x-input label="Example field" name="example" placeholder="Write something…"
                             hint="Helper text renders here." />
                </div>
            </div>
        </x-card>

    </div>
</x-layouts.app>
