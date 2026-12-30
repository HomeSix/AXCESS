{{--
    Authenticated shell: paper workspace + collapsible ink rail on the right.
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
<div x-data="{ open: window.innerWidth >= 1024 }" class="min-h-full">

    {{-- Backdrop (mobile) --}}
    <div x-show="open" x-cloak x-transition.opacity
         @click="open = false"
         class="fixed inset-0 z-40 bg-black/50 lg:hidden"></div>

    {{-- Ink rail, anchored right --}}
    <aside x-cloak
           :class="open ? 'translate-x-0' : 'translate-x-full'"
           class="fixed inset-y-0 right-0 z-50 flex w-60 flex-col border-l border-rail bg-rail text-rail-fg transition-transform duration-200">
        <div class="flex h-28 flex-col items-center justify-center border-b border-rail-fg/15 px-4">
            <a href="{{ route('dashboard') }}" class="flex items-center justify-center">
                <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}" class="h-14 w-auto">
            </a>
            <p class="mt-2 font-mono text-[8px] uppercase tracking-[0.3em] text-rail-fg/40">Staff scheduling</p>
        </div>

        <nav class="flex-1 overflow-y-auto py-4">
            @isset($navigation)
                {{ $navigation }}
            @else
                @include('partials.navigation')
            @endisset
        </nav>

        <div class="border-t border-rail-fg/15 p-3">
            @auth
                <div class="flex items-center gap-3 px-1 py-1">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center border border-rail-fg/30 font-mono text-[10px] font-medium text-rail-fg">
                        {{ auth()->user()->initials() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-medium text-rail-fg">{{ auth()->user()->name }}</p>
                        <p class="truncate font-mono text-[9px] uppercase tracking-[0.14em] text-rail-fg/50">{{ auth()->user()->role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Sign out" aria-label="Sign out"
                                class="inline-flex h-7 w-7 items-center justify-center text-rail-fg/50 transition hover:text-rail-fg">
                            <x-icon name="logout" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </aside>

    {{-- Workspace --}}
    <div class="flex min-h-full flex-col pb-12 transition-[padding] duration-200"
         :class="open ? 'lg:pr-60' : 'lg:pr-0'">
        <header class="sticky top-0 z-30 flex h-14 items-center gap-4 border-b border-border bg-bg/90 px-5 backdrop-blur sm:px-8">
            <div class="min-w-0 flex-1">
                <h1 class="truncate font-mono text-[10px] font-medium uppercase tracking-[0.22em] text-muted">
                    {{ $title ?? 'Dashboard' }}
                </h1>
            </div>

            {{ $header ?? '' }}

            <button type="button"
                    onclick="(function(){const dark=document.documentElement.classList.toggle('dark');localStorage.setItem('axcess-theme',dark?'dark':'light');})()"
                    class="inline-flex h-8 w-8 items-center justify-center border border-border text-muted transition hover:border-fg hover:text-fg"
                    title="Toggle theme" aria-label="Toggle theme">
                <x-icon name="sun" class="h-4 w-4 dark:hidden" />
                <x-icon name="moon" class="hidden h-4 w-4 dark:block" />
            </button>

            <button type="button" @click="open = !open"
                    class="inline-flex h-8 w-8 items-center justify-center border border-border text-muted transition hover:border-fg hover:text-fg"
                    aria-label="Toggle navigation" :aria-expanded="open">
                <x-icon name="menu" class="h-5 w-5" />
            </button>
        </header>

        <main class="mx-auto w-full max-w-content flex-1 px-5 py-8 sm:px-8">
            @include('partials.flash')

            {{ $slot }}
        </main>
    </div>

    {{-- Status bar --}}
    <div class="fixed inset-x-0 bottom-0 z-20 flex h-8 items-center justify-between border-t border-border bg-card px-4 transition-[right] duration-200"
         :class="open ? 'lg:right-60' : 'lg:right-0'"
         x-data="{ now: new Date() }" x-init="setInterval(() => now = new Date(), 1000)">
        <div class="flex min-w-0 flex-1 items-center gap-2 overflow-hidden sm:gap-4">
            <span class="shrink-0 font-mono text-[9px] uppercase tracking-[0.2em] text-muted">AXCESS</span>
            <span class="hidden min-w-0 truncate font-mono text-[9px] uppercase tracking-[0.16em] text-muted sm:inline">
                {{ auth()->user()?->branch?->name ?? 'All branches' }}
            </span>
            <span class="hidden h-3 w-px shrink-0 bg-border sm:inline-block" aria-hidden="true"></span>
            <a href="https://mavsolutions.com.my" target="_blank" rel="noopener noreferrer"
               class="inline-flex shrink-0 items-center font-mono text-[9px] uppercase tracking-[0.12em] text-muted underline-offset-4 transition hover:text-fg hover:underline focus-visible:text-fg focus-visible:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card">
                Developed by Mav Solutions
            </a>
        </div>

        <div class="ml-3 flex shrink-0 items-center gap-4">
            <span class="font-mono text-[9px] uppercase tracking-[0.16em] text-muted">
                <span x-text="now.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' })"></span>
            </span>
            <span class="hidden font-mono text-[9px] uppercase tracking-[0.16em] text-muted sm:inline">{{ now()->format('D j M Y') }}</span>
        </div>
    </div>
</div>

@include('partials.scripts')
<script>
    // Reload when a protected page is restored from bfcache (for example after sign-out).
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
</script>
</body>
</html>
