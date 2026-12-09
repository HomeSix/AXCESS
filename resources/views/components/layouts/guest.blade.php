{{--
    Guest shell (login, future password flows).
    Usage: <x-layouts.guest> ... </x-layouts.guest>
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
<div class="flex min-h-full flex-col items-center justify-center px-4 py-10">

    <div class="mb-6 flex items-center gap-2.5">
        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-sm font-bold text-primary-foreground">
            A
        </div>
        <span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
    </div>

    <div class="w-full max-w-sm rounded-xl border border-zinc-200 bg-white p-6 shadow-card sm:p-8">
        {{ $slot }}
    </div>

    <p class="mt-6 text-xs text-zinc-400">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
</div>

@include('partials.scripts')
</body>
</html>
