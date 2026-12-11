{{--
    Guest shell — poster: ink panel with the opening window, paper access sheet.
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
<div class="grid min-h-full lg:grid-cols-12">

    {{-- Ink panel --}}
    <aside class="relative hidden flex-col justify-between overflow-hidden bg-rail p-10 text-rail-fg lg:col-span-5 lg:flex xl:p-12">
        <div class="flex items-start justify-between">
            <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}" class="h-16 w-auto">
            <p class="font-mono text-[9px] uppercase tracking-[0.28em] text-rail-fg/40">Est. 2026</p>
        </div>

        <div>
            <p class="font-mono text-[9px] uppercase tracking-[0.28em] text-rail-fg/40">Coverage window</p>
            <p class="mt-2 font-display text-[clamp(5rem,11vw,9rem)] font-semibold leading-[0.85] tracking-[-0.05em] text-rail-fg tabular">
                08<span class="text-rail-fg/35">—</span>22
            </p>
            <p class="mt-3 max-w-[26ch] font-mono text-[10px] uppercase leading-relaxed tracking-[0.14em] text-rail-fg/50">
                Thirty-minute checks · doctor and nurse minimums · branch by branch
            </p>
        </div>

        <div>
            <p class="max-w-[30ch] font-display text-2xl font-semibold leading-[1.1] tracking-[-0.02em] text-rail-fg">
                Coverage you can prove, hour by hour.
            </p>

            <div class="mt-8 flex items-end justify-between border-t border-rail-fg/15 pt-4"
                 x-data="{ now: new Date() }" x-init="setInterval(() => now = new Date(), 1000)">
                <div>
                    <p class="font-mono text-[9px] uppercase tracking-[0.22em] text-rail-fg/40">Local time</p>
                    <p class="mt-1 font-mono text-2xl tabular text-rail-fg"
                       x-text="now.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' })"></p>
                </div>
                <p class="font-mono text-[9px] uppercase tracking-[0.2em] text-rail-fg/40">
                    {{ now()->format('D j M Y') }}
                </p>
            </div>
        </div>
    </aside>

    {{-- Access sheet --}}
    <main class="flex flex-col lg:col-span-7">
        <header class="flex items-center justify-between border-b border-border px-6 py-3 sm:px-10">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                     class="h-8 w-auto lg:hidden dark:hidden">
                <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                     class="hidden h-8 w-auto lg:hidden dark:block">
                <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-muted">
                    AXCESS <span class="text-border">/</span> Access
                </p>
            </div>

            <button type="button"
                    onclick="(function(){const dark=document.documentElement.classList.toggle('dark');localStorage.setItem('axcess-theme',dark?'dark':'light');})()"
                    class="inline-flex h-8 w-8 items-center justify-center border border-border text-muted transition hover:border-fg hover:text-fg"
                    title="Toggle theme" aria-label="Toggle theme">
                <x-icon name="sun" class="h-4 w-4 dark:hidden" />
                <x-icon name="moon" class="hidden h-4 w-4 dark:block" />
            </button>
        </header>

        <div class="flex flex-1 items-center px-6 py-10 sm:px-10">
            <div class="w-full max-w-[420px]">
                {{ $slot }}
            </div>
        </div>

        <footer class="flex items-baseline justify-between border-t border-border px-6 py-3 sm:px-10">
            <p class="font-mono text-[9px] uppercase tracking-[0.2em] text-muted">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
            <p class="font-mono text-[9px] uppercase tracking-[0.2em] text-muted">Admin · Manager · Staff</p>
        </footer>
    </main>
</div>

@include('partials.scripts')
</body>
</html>
