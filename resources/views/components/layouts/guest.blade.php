{{--
    Guest shell (login, future password flows).
    Split layout: brand panel + form panel.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name') }}</title>

    @include('partials.styles')
</head>
<body class="h-full bg-bg font-sans text-fg antialiased">
<div class="flex min-h-full">

    {{-- Brand panel --}}
    <div class="relative hidden w-1/2 overflow-hidden bg-primary/5 lg:flex lg:flex-col lg:justify-between lg:p-12">
        <div class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-primary/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-32 -right-16 h-96 w-96 rounded-full bg-accent/20 blur-3xl"></div>

        <div class="relative">
            <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                 class="h-10 w-auto dark:hidden">
            <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                 class="hidden h-10 w-auto dark:block">
        </div>

        <div class="relative max-w-md">
            <h1 class="font-display text-3xl font-extrabold leading-tight tracking-tight text-fg">
                Schedules that hold up when the clinic gets busy.
            </h1>
            <p class="mt-4 text-base leading-relaxed text-muted">
                Build rosters, approve leave, and see exactly when coverage drops — slot by slot.
            </p>

            <div class="mt-8 flex flex-wrap gap-2">
                <x-badge variant="success">Coverage checks</x-badge>
                <x-badge variant="accent">Week &amp; month views</x-badge>
                <x-badge variant="secondary">Audit trail</x-badge>
            </div>
        </div>

        <p class="relative text-xs text-muted">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
    </div>

    {{-- Form panel --}}
    <div class="flex w-full flex-col justify-center px-5 py-10 sm:px-8 lg:w-1/2">
        <div class="mx-auto w-full max-w-sm">
            <div class="mb-8 flex items-center justify-between lg:hidden">
                <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                     class="h-8 w-auto dark:hidden">
                <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                     class="hidden h-8 w-auto dark:block">
            </div>

            <div class="mb-6 flex items-center justify-between">
                <p class="text-sm font-medium text-muted">Sign in to your workspace</p>
                <button type="button"
                        onclick="(function(){const dark=document.documentElement.classList.toggle('dark');localStorage.setItem('axcess-theme',dark?'dark':'light');})()"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-border bg-card text-muted transition hover:bg-subtle hover:text-fg"
                        title="Toggle theme" aria-label="Toggle theme">
                    <x-icon name="sun" class="h-4 w-4 dark:hidden" />
                    <x-icon name="moon" class="hidden h-4 w-4 dark:block" />
                </button>
            </div>

            {{ $slot }}

            <p class="mt-8 text-center text-xs text-muted lg:text-left">
                &copy; {{ date('Y') }} {{ config('app.name') }}
            </p>
        </div>
    </div>
</div>

@include('partials.scripts')
</body>
</html>
