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
<body class="flex min-h-screen flex-col">
    <main class="flex flex-1 items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            {{ $slot }}
        </div>
    </main>

    <footer class="border-t border-border bg-card px-4 py-3">
        <p class="text-center font-mono text-[10px] uppercase tracking-[0.16em] text-muted">
            <a href="https://mavsolutions.com.my" target="_blank" rel="noopener noreferrer"
               class="inline-block px-1 py-0.5 underline-offset-4 transition hover:text-fg hover:underline focus-visible:text-fg focus-visible:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-card">
                Developed by Mav Solutions
            </a>
        </p>
    </footer>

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
