{{-- Bare guest shell. No layout decisions — just the page and the slot. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' — '.config('app.name') : config('app.name') }}</title>
    @include('partials.styles')
</head>
<body>
    <main>
        {{ $slot }}
    </main>

    @include('partials.scripts')
</body>
</html>
