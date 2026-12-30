{{-- Bare guest shell. Centred, no other layout decisions. --}}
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
    <main class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-sm">
            {{ $slot }}
        </div>
    </main>

    @include('partials.scripts')
    <script>
        // If the browser restores this page from bfcache after sign-in, reload so the
        // guest middleware can redirect the authenticated user to the dashboard.
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
</html>
