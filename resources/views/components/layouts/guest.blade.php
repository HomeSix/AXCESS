{{--
    Guest shell — the login page is a shift board: time axis, hour rules,
    faint staff lanes, a live "now" marker, and the access block pinned on it.
--}}
@php
    $boardOpen = 8;
    $boardClose = 22;
    $hourHeight = 56;
    $boardHeight = ($boardClose - $boardOpen) * $hourHeight;
    $nowMinutes = now()->hour * 60 + now()->minute;
    $nowOffset = ($nowMinutes - $boardOpen * 60) / 60 * $hourHeight;
    $showNow = $nowMinutes >= $boardOpen * 60 && $nowMinutes <= $boardClose * 60;

    $lanes = [
        ['name' => 'Doctor', 'min' => 'min 1', 'top' => 0, 'hours' => 8],
        ['name' => 'Nurse', 'min' => 'min 2', 'top' => 2, 'hours' => 12],
        ['name' => 'Reception', 'min' => 'min 1', 'top' => 4, 'hours' => 8],
    ];
@endphp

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
<div class="relative min-h-full overflow-hidden">

    {{-- Hour rules across the page --}}
    <div class="pointer-events-none absolute inset-0 hidden lg:block"
         style="background-image: repeating-linear-gradient(to bottom, transparent 0, transparent {{ $hourHeight - 1 }}px, rgb(var(--border) / 0.45) {{ $hourHeight - 1 }}px, rgb(var(--border) / 0.45) {{ $hourHeight }}px); background-position: 0 5.5rem;"></div>

    {{-- Time axis --}}
    <div class="pointer-events-none absolute bottom-0 left-0 top-0 hidden w-16 border-r border-border lg:block">
        <div class="relative mt-[5.5rem]" style="height: {{ $boardHeight }}px;">
            @for ($h = $boardOpen; $h <= $boardClose; $h++)
                <span class="absolute right-2 font-mono text-[9px] tabular text-muted"
                      style="top: {{ ($h - $boardOpen) * $hourHeight - 5 }}px;">
                    {{ sprintf('%02d:00', $h) }}
                </span>
            @endfor

            @if ($showNow)
                <span class="absolute right-1 -translate-y-1/2 bg-primary px-1 py-0.5 font-mono text-[8px] uppercase tracking-[0.1em] text-primary-foreground"
                      style="top: {{ $nowOffset }}px;">now</span>
            @endif
        </div>
    </div>

    {{-- Faint staff lanes --}}
    <div class="pointer-events-none absolute inset-y-0 left-16 right-0 hidden lg:grid lg:grid-cols-3">
        @foreach ($lanes as $lane)
            <div class="relative border-l border-border/50">
                <div class="absolute left-3 top-[4.6rem] flex items-baseline gap-2">
                    <span class="font-mono text-[9px] uppercase tracking-[0.18em] text-muted/70">{{ $lane['name'] }}</span>
                    <span class="font-mono text-[8px] uppercase tracking-[0.12em] text-muted/40">{{ $lane['min'] }}</span>
                </div>

                <div class="absolute inset-x-3 rounded-sm border border-border/50 border-l-2 border-l-border/70 bg-subtle/20"
                     style="top: calc(5.5rem + {{ $lane['top'] * $hourHeight }}px); height: {{ $lane['hours'] * $hourHeight }}px;">
                </div>
            </div>
        @endforeach

        @if ($showNow)
            <div class="pointer-events-none absolute inset-x-0 z-0" style="top: calc(5.5rem + {{ $nowOffset }}px);">
                <div class="border-t border-primary/60"></div>
            </div>
        @endif
    </div>

    {{-- Masthead --}}
    <header class="relative z-10 flex items-center justify-between px-6 py-4 lg:pl-24">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                 class="h-9 w-auto dark:hidden">
            <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                 class="hidden h-9 w-auto dark:block">
            <span class="font-mono text-[9px] uppercase tracking-[0.22em] text-muted">
                <span class="text-border">/</span> Access
            </span>
        </div>

        <div class="flex items-center gap-4">
            <span class="hidden font-mono text-[9px] uppercase tracking-[0.18em] text-muted sm:inline">
                {{ now()->format('D j M Y') }}
            </span>
            <button type="button"
                    onclick="(function(){const dark=document.documentElement.classList.toggle('dark');localStorage.setItem('axcess-theme',dark?'dark':'light');})()"
                    class="inline-flex h-8 w-8 items-center justify-center border border-border bg-bg text-muted transition hover:border-fg hover:text-fg"
                    title="Toggle theme" aria-label="Toggle theme">
                <x-icon name="sun" class="h-4 w-4 dark:hidden" />
                <x-icon name="moon" class="hidden h-4 w-4 dark:block" />
            </button>
        </div>
    </header>

    {{-- Access block pinned to the board --}}
    <main class="relative z-10 px-5 pb-16 pt-6 sm:px-8 lg:pl-24 lg:pt-10">
        <div class="w-full max-w-[420px]">
            {{ $slot }}
        </div>

        <p class="mt-8 max-w-[46ch] font-mono text-[9px] uppercase leading-relaxed tracking-[0.16em] text-muted/70">
            Coverage window 08:00–22:00 · thirty-minute checks · branch-scoped rosters
        </p>
    </main>
</div>

@include('partials.scripts')
</body>
</html>
