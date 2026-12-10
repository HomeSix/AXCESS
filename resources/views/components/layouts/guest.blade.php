{{--
    Guest shell — editorial split: statement panel + form panel.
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

    {{-- Statement panel --}}
    <div class="relative hidden w-[55%] flex-col justify-between border-r border-border bg-card px-12 py-12 lg:flex">
        <div class="flex items-center justify-between">
            <a href="/">
                <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                     class="h-12 w-auto dark:hidden">
                <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                     class="hidden h-12 w-auto dark:block">
            </a>
            <span class="font-mono text-[10px] uppercase tracking-[0.2em] text-muted">{{ now()->format('Y') }}</span>
        </div>

        <div class="max-w-[34ch]">
            <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-muted">Clinic staff scheduling</p>
            <h1 class="mt-4 font-display text-[clamp(2.25rem,4.2vw,3.5rem)] font-semibold leading-[1.02] tracking-[-0.035em] text-fg">
                Coverage you can prove, hour by hour.
            </h1>
            <p class="mt-5 max-w-[42ch] text-[15px] leading-relaxed text-fg-soft">
                Rosters, leave, standby and replacements on one board — with the 30-minute
                checks that show exactly when a clinic is short.
            </p>
        </div>

        <div class="flex items-center justify-between border-t border-border pt-4">
            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Admin · Manager · Staff</p>
            <p class="font-mono text-[10px] text-muted">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
        </div>
    </div>

    {{-- Form panel --}}
    <div class="flex w-full flex-col justify-center px-6 py-12 sm:px-10 lg:w-[45%]">
        <div class="mx-auto w-full max-w-[360px]">
            <div class="mb-8 flex items-center justify-between lg:hidden">
                <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                     class="h-10 w-auto dark:hidden">
                <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                     class="hidden h-10 w-auto dark:block">
            </div>

            <div class="mb-6 flex items-center justify-between border-b border-border pb-3">
                <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Account access</p>
                <button type="button"
                        onclick="(function(){const dark=document.documentElement.classList.toggle('dark');localStorage.setItem('axcess-theme',dark?'dark':'light');})()"
                        class="inline-flex h-7 w-7 items-center justify-center border border-border text-muted transition hover:border-fg hover:text-fg"
                        title="Toggle theme" aria-label="Toggle theme">
                    <x-icon name="sun" class="h-3.5 w-3.5 dark:hidden" />
                    <x-icon name="moon" class="hidden h-3.5 w-3.5 dark:block" />
                </button>
            </div>

            {{ $slot }}
        </div>
    </div>
</div>

@include('partials.scripts')
</body>
</html>
