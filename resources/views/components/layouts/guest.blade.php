{{--
    Guest shell — a single editorial sheet: masthead rule, asymmetric 7/5 body, folio rule.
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
<div class="flex min-h-full flex-col">

    {{-- Masthead --}}
    <header class="border-b border-border">
        <div class="mx-auto flex w-full max-w-content flex-wrap items-baseline justify-between gap-2 px-6 py-3">
            <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-muted">
                AXCESS <span class="text-border">/</span> Staff scheduling
            </p>
            <div class="flex items-center gap-4">
                <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">{{ now()->format('D j M Y') }}</p>
                <button type="button"
                        onclick="(function(){const dark=document.documentElement.classList.toggle('dark');localStorage.setItem('axcess-theme',dark?'dark':'light');})()"
                        class="inline-flex h-7 w-7 items-center justify-center border border-border text-muted transition hover:border-fg hover:text-fg"
                        title="Toggle theme" aria-label="Toggle theme">
                    <x-icon name="sun" class="h-3.5 w-3.5 dark:hidden" />
                    <x-icon name="moon" class="hidden h-3.5 w-3.5 dark:block" />
                </button>
            </div>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto w-full max-w-content px-6 py-8 lg:py-16">
            <div class="grid gap-10 lg:grid-cols-12 lg:gap-16">

                {{-- Statement column (desktop only; mobile goes straight to the form) --}}
                <section class="hidden lg:col-span-7 lg:block">
                    <a href="/" class="inline-flex">
                        <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                             class="h-16 w-auto dark:hidden">
                        <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                             class="hidden h-16 w-auto dark:block">
                    </a>

                    <h1 class="mt-8 max-w-[18ch] font-display text-[clamp(2.25rem,5vw,4rem)] font-semibold leading-[0.98] tracking-[-0.04em] text-fg">
                        Coverage you can prove, hour by hour.
                    </h1>

                    <p class="mt-6 max-w-[52ch] text-[15px] leading-relaxed text-fg-soft">
                        Rosters, leave, standby and replacements on one board — with the
                        30-minute checks that show exactly when a clinic is short.
                    </p>

                    <ol class="mt-10 max-w-[52ch] border-t border-border">
                        @foreach ([
                            ['01', 'Thirty-minute coverage checks against per-position minimums'],
                            ['02', 'One roster per branch, scoped to the people who work there'],
                            ['03', 'Every sensitive change written to an audit log'],
                        ] as [$number, $line])
                            <li class="flex items-baseline gap-4 border-b border-border/60 py-3">
                                <span class="font-mono text-[10px] tabular text-muted">{{ $number }}</span>
                                <span class="text-[14px] leading-snug text-fg-soft">{{ $line }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>

                {{-- Form column --}}
                <section class="lg:col-span-5 lg:border-l lg:border-border lg:pl-12">
                    <div class="mb-8 lg:hidden">
                        <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                             class="h-12 w-auto dark:hidden">
                        <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                             class="hidden h-12 w-auto dark:block">
                        <p class="mt-4 max-w-[36ch] text-[14px] leading-relaxed text-muted">
                            Staff scheduling with 30-minute coverage checks.
                        </p>
                    </div>

                    {{ $slot }}
                </section>
            </div>
        </div>
    </main>

    {{-- Folio --}}
    <footer class="border-t border-border">
        <div class="mx-auto flex w-full max-w-content flex-wrap items-baseline justify-between gap-2 px-6 py-3">
            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Admin · Manager · Staff</p>
        </div>
    </footer>
</div>

@include('partials.scripts')
</body>
</html>
