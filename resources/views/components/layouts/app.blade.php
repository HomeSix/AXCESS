{{--
    Authenticated application shell.
    Usage: <x-layouts.app title="Dashboard"> ... </x-layouts.app>
    Optional named slots: <x-slot:navigation>, <x-slot:header>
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
<body class="h-full bg-zinc-50 font-sans text-zinc-900 antialiased">
<div x-data="{ sidebarOpen: false }" class="min-h-full">

    {{-- Mobile backdrop --}}
    <div x-show="sidebarOpen" x-cloak x-transition.opacity
         @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-zinc-900/40 backdrop-blur-sm lg:hidden"></div>

    {{-- Sidebar --}}
    <aside x-cloak
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-zinc-200 bg-white transition-transform duration-200 lg:translate-x-0">
        <div class="flex h-16 items-center gap-2.5 border-b border-zinc-200 px-6">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-sm font-bold text-primary-foreground">
                A
            </div>
            <span class="text-base font-semibold tracking-tight">{{ config('app.name') }}</span>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            @isset($navigation)
                {{ $navigation }}
            @else
                @include('partials.navigation')
            @endisset
        </nav>

        <div class="border-t border-zinc-200 p-3">
            @auth
                <div class="flex items-center gap-3 rounded-lg px-2 py-2">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-sm font-semibold text-zinc-600">
                        {{ auth()->user()->initials() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-zinc-900">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs capitalize text-zinc-500">{{ auth()->user()->role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Sign out" aria-label="Sign out"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-md text-zinc-400 transition hover:bg-zinc-100 hover:text-zinc-900">
                            <x-icon name="logout" class="h-[18px] w-[18px]" />
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </aside>

    {{-- Main column --}}
    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-zinc-200 bg-white/80 px-4 backdrop-blur sm:px-6 lg:px-8">
            <button type="button" @click="sidebarOpen = true"
                    class="-ml-1 inline-flex h-9 w-9 items-center justify-center rounded-md text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 lg:hidden"
                    aria-label="Open navigation">
                <x-icon name="menu" class="h-5 w-5" />
            </button>

            <div class="min-w-0 flex-1">
                <h1 class="truncate text-lg font-semibold tracking-tight">{{ $title ?? 'Dashboard' }}</h1>
            </div>

            {{ $header ?? '' }}
        </header>

        <main class="px-4 py-6 sm:px-6 lg:px-8">
            @include('partials.flash')

            {{ $slot }}
        </main>
    </div>
</div>

@include('partials.scripts')
</body>
</html>
