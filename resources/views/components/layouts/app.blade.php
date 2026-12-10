{{--
    Authenticated application shell — editorial layout.
    Usage: <x-layouts.app title="Dashboard"> ... </x-layouts.app>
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
<div x-data="{ sidebarOpen: false }" class="min-h-full">

    <div x-show="sidebarOpen" x-cloak x-transition.opacity
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-zinc-900/40 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside x-cloak
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-60 flex-col border-r border-border bg-card transition-transform duration-200 lg:translate-x-0">
        <div class="flex h-24 items-center justify-center border-b border-border px-5">
            <a href="{{ route('dashboard') }}" class="flex items-center justify-center">
                <img src="{{ asset('images/brand/logo-dark.png') }}" alt="{{ config('app.name') }}"
                     class="h-12 w-auto dark:hidden">
                <img src="{{ asset('images/brand/logo-light.png') }}" alt="{{ config('app.name') }}"
                     class="hidden h-12 w-auto dark:block">
            </a>
        </div>

        <div class="px-5 pb-1 pt-5">
            <p class="font-mono text-[9px] font-medium uppercase tracking-[0.22em] text-muted">Menu</p>
        </div>

        <nav class="flex-1 space-y-0.5 overflow-y-auto px-2 py-2">
            @isset($navigation)
                {{ $navigation }}
            @else
                @include('partials.navigation')
            @endisset
        </nav>

        <div class="border-t border-border p-3">
            @auth
                <div class="flex items-center gap-3 px-1 py-1">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center border border-border bg-subtle font-mono text-[10px] font-semibold text-fg-soft">
                        {{ auth()->user()->initials() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[13px] font-medium text-fg">{{ auth()->user()->name }}</p>
                        <p class="truncate font-mono text-[9px] uppercase tracking-[0.14em] text-muted">{{ auth()->user()->role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Sign out" aria-label="Sign out"
                                class="inline-flex h-7 w-7 items-center justify-center text-muted transition hover:text-fg">
                            <x-icon name="logout" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </aside>

    {{-- Main column --}}
    <div class="lg:pl-60">
        <header class="sticky top-0 z-30 flex h-14 items-center gap-4 border-b border-border bg-bg/90 px-5 backdrop-blur sm:px-8">
            <button type="button" @click="sidebarOpen = true"
                    class="-ml-1 inline-flex h-8 w-8 items-center justify-center text-muted transition hover:text-fg lg:hidden"
                    aria-label="Open navigation">
                <x-icon name="menu" class="h-5 w-5" />
            </button>

            <div class="min-w-0 flex-1">
                <h1 class="truncate font-mono text-[11px] font-medium uppercase tracking-[0.18em] text-muted">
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
        </header>

        <main class="mx-auto w-full max-w-content px-5 py-8 sm:px-8">
            @include('partials.flash')

            {{ $slot }}
        </main>
    </div>
</div>

@include('partials.scripts')
</body>
</html>
