<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

<script>
    // Apply the saved theme before first paint to avoid a flash.
    (function () {
        const saved = localStorage.getItem('axcess-theme');
        const dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (dark) document.documentElement.classList.add('dark');
    })();
</script>

<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    display: ['"Plus Jakarta Sans"', 'Inter', 'ui-sans-serif', 'sans-serif'],
                },
                colors: {
                    bg: 'rgb(var(--bg) / <alpha-value>)',
                    card: 'rgb(var(--card) / <alpha-value>)',
                    border: 'rgb(var(--border) / <alpha-value>)',
                    fg: 'rgb(var(--fg) / <alpha-value>)',
                    'fg-soft': 'rgb(var(--fg-soft) / <alpha-value>)',
                    muted: 'rgb(var(--muted) / <alpha-value>)',
                    subtle: 'rgb(var(--subtle) / <alpha-value>)',
                    primary: {
                        DEFAULT: 'rgb(var(--primary) / <alpha-value>)',
                        foreground: 'rgb(var(--primary-fg) / <alpha-value>)',
                        hover: 'rgb(var(--primary-hover) / <alpha-value>)',
                    },
                    accent: {
                        DEFAULT: 'rgb(var(--accent) / <alpha-value>)',
                        foreground: 'rgb(var(--accent-fg) / <alpha-value>)',
                    },
                    danger: {
                        DEFAULT: 'rgb(var(--danger) / <alpha-value>)',
                        foreground: 'rgb(255 255 255 / <alpha-value>)',
                        hover: 'rgb(var(--danger-hover) / <alpha-value>)',
                    },
                    // Keep the legacy aliases used by the views.
                    destructive: {
                        DEFAULT: 'rgb(var(--danger) / <alpha-value>)',
                        foreground: 'rgb(255 255 255 / <alpha-value>)',
                        hover: 'rgb(var(--danger-hover) / <alpha-value>)',
                    },
                    secondary: {
                        DEFAULT: 'rgb(var(--subtle) / <alpha-value>)',
                        foreground: 'rgb(var(--fg) / <alpha-value>)',
                        hover: 'rgb(var(--border) / <alpha-value>)',
                    },
                    // Map the neutral scale onto theme tokens so every existing
                    // zinc-* utility follows light/dark automatically.
                    zinc: {
                        50: 'rgb(var(--subtle) / <alpha-value>)',
                        100: 'rgb(var(--subtle) / <alpha-value>)',
                        200: 'rgb(var(--border) / <alpha-value>)',
                        300: 'rgb(var(--border) / <alpha-value>)',
                        400: 'rgb(var(--muted) / <alpha-value>)',
                        500: 'rgb(var(--muted) / <alpha-value>)',
                        600: 'rgb(var(--fg-soft) / <alpha-value>)',
                        700: 'rgb(var(--fg-soft) / <alpha-value>)',
                        800: 'rgb(var(--fg) / <alpha-value>)',
                        900: 'rgb(var(--fg) / <alpha-value>)',
                        950: 'rgb(var(--fg) / <alpha-value>)',
                    },
                },
                borderRadius: {
                    lg: '1rem',
                    md: '0.75rem',
                    sm: '0.5rem',
                },
                boxShadow: {
                    card: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 8px 24px -12px rgb(15 23 42 / 0.12)',
                    lift: '0 2px 6px 0 rgb(15 23 42 / 0.06), 0 18px 40px -20px rgb(15 23 42 / 0.22)',
                },
            },
        },
    };
</script>

<style>
    :root {
        --bg: 246 249 252;
        --card: 255 255 255;
        --border: 226 232 240;
        --fg: 15 23 42;
        --fg-soft: 51 65 85;
        --muted: 100 116 139;
        --subtle: 241 245 249;
        --primary: 16 185 129;
        --primary-hover: 5 150 105;
        --primary-fg: 255 255 255;
        --accent: 59 130 246;
        --accent-fg: 255 255 255;
        --danger: 220 38 38;
        --danger-hover: 185 28 28;
    }

    .dark {
        --bg: 8 13 24;
        --card: 17 25 40;
        --border: 32 43 62;
        --fg: 226 232 240;
        --fg-soft: 203 213 225;
        --muted: 148 163 184;
        --subtle: 23 32 49;
        --primary: 52 211 153;
        --primary-hover: 16 185 129;
        --primary-fg: 6 24 18;
        --accent: 96 165 250;
        --accent-fg: 8 20 40;
        --danger: 248 113 113;
        --danger-hover: 239 68 68;
    }

    html { color-scheme: light; }
    html.dark { color-scheme: dark; }

    [x-cloak] { display: none !important; }

    body {
        background-color: rgb(var(--bg));
        color: rgb(var(--fg));
    }

    /* Panels written as bg-white in the views follow the card token in dark mode. */
    .dark .bg-white { background-color: rgb(var(--card)); }
    .dark .bg-white\/80 { background-color: rgb(var(--card) / 0.85); }
    .dark .bg-zinc-900\/40 { background-color: rgb(0 0 0 / 0.6); }

    /* Soft status colours for flash messages and inline notices. */
    .dark .bg-emerald-50 { background-color: rgb(16 185 129 / 0.12); }
    .dark .border-emerald-200 { border-color: rgb(16 185 129 / 0.3); }
    .dark .text-emerald-700, .dark .text-emerald-800 { color: rgb(110 231 183); }

    .dark .bg-red-50, .dark .bg-red-50\/60 { background-color: rgb(248 113 113 / 0.12); }
    .dark .border-red-100, .dark .border-red-200 { border-color: rgb(248 113 113 / 0.28); }
    .dark .text-red-600, .dark .text-red-700, .dark .text-red-800 { color: rgb(252 165 165); }
    .dark .hover\:bg-red-50:hover { background-color: rgb(248 113 113 / 0.14); }
    .dark .hover\:text-red-700:hover { color: rgb(254 202 202); }

    .dark .bg-amber-50 { background-color: rgb(245 158 11 / 0.12); }
    .dark .border-amber-200 { border-color: rgb(245 158 11 / 0.3); }
    .dark .text-amber-600, .dark .text-amber-700, .dark .text-amber-800 { color: rgb(252 211 77); }
    .dark .hover\:bg-amber-50:hover { background-color: rgb(245 158 11 / 0.14); }

    .dark .bg-emerald-50\/60 { background-color: rgb(16 185 129 / 0.10); }
    .dark .hover\:bg-emerald-50:hover { background-color: rgb(16 185 129 / 0.14); }

    ::-webkit-scrollbar { width: 10px; height: 10px; }
    ::-webkit-scrollbar-thumb {
        background: rgb(var(--border));
        border-radius: 9999px;
        border: 2px solid transparent;
        background-clip: content-box;
    }
    ::-webkit-scrollbar-thumb:hover { background: rgb(var(--muted) / 0.6); background-clip: content-box; }
    ::-webkit-scrollbar-track { background: transparent; }
</style>
