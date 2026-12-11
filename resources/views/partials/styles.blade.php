<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500;600&family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&display=swap" rel="stylesheet">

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
                    sans: ['Inter', 'Helvetica Neue', 'Arial', 'sans-serif'],
                    display: ['"Source Serif 4"', 'Georgia', 'Times New Roman', 'serif'],
                    mono: ['"IBM Plex Mono"', 'SFMono-Regular', 'Consolas', 'monospace'],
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
                    success: 'rgb(var(--success) / <alpha-value>)',
                    warning: 'rgb(var(--warning) / <alpha-value>)',
                    rail: {
                        DEFAULT: 'rgb(var(--rail) / <alpha-value>)',
                        fg: 'rgb(var(--rail-fg) / <alpha-value>)',
                    },
                    danger: {
                        DEFAULT: 'rgb(var(--danger) / <alpha-value>)',
                        foreground: 'rgb(var(--primary-fg) / <alpha-value>)',
                        hover: 'rgb(var(--danger-hover) / <alpha-value>)',
                    },
                    destructive: {
                        DEFAULT: 'rgb(var(--danger) / <alpha-value>)',
                        foreground: 'rgb(var(--primary-fg) / <alpha-value>)',
                        hover: 'rgb(var(--danger-hover) / <alpha-value>)',
                    },
                    secondary: {
                        DEFAULT: 'rgb(var(--subtle) / <alpha-value>)',
                        foreground: 'rgb(var(--fg) / <alpha-value>)',
                        hover: 'rgb(var(--border) / <alpha-value>)',
                    },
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
                    sm: '0px',
                    md: '2px',
                    lg: '4px',
                    xl: '8px',
                },
                boxShadow: {
                    card: '0 1px 0 rgb(28 27 24 / 0.08)',
                    lift: '0 8px 24px rgb(28 27 24 / 0.08)',
                },
                maxWidth: {
                    content: '1320px',
                },
            },
        },
    };
</script>

<style>
    :root {
        color-scheme: light;
        --bg: 243 240 232;
        --card: 250 248 242;
        --border: 200 193 180;
        --fg: 28 27 24;
        --fg-soft: 51 48 42;
        --muted: 104 99 91;
        --subtle: 226 220 207;
        --primary: 168 50 40;
        --primary-hover: 140 40 32;
        --primary-fg: 255 250 242;
        --accent: 49 91 120;
        --accent-fg: 255 255 255;
        --danger: 168 50 40;
        --danger-hover: 140 40 32;
        --success: 24 121 78;
        --warning: 154 103 0;
        --rail: 28 27 24;
        --rail-fg: 243 240 232;
    }

    .dark {
        color-scheme: dark;
        --bg: 25 25 23;
        --card: 33 33 30;
        --border: 74 72 65;
        --fg: 244 240 231;
        --fg-soft: 214 209 197;
        --muted: 176 170 158;
        --subtle: 53 51 46;
        --primary: 230 106 92;
        --primary-hover: 200 80 66;
        --primary-fg: 33 23 21;
        --accent: 142 184 210;
        --accent-fg: 10 20 28;
        --danger: 230 106 92;
        --danger-hover: 200 80 66;
        --success: 74 222 128;
        --warning: 251 191 36;
        --rail: 14 14 13;
        --rail-fg: 244 240 231;
    }

    [x-cloak] { display: none !important; }

    body {
        background-color: rgb(var(--bg));
        color: rgb(var(--fg));
        font-feature-settings: "kern" 1, "liga" 1;
    }

    h1, h2, h3 { text-wrap: balance; }

    /* Panels written as bg-white in the views follow the surface token. */
    .dark .bg-white { background-color: rgb(var(--card)); }
    .dark .bg-white\/80 { background-color: rgb(var(--card) / 0.88); }
    .dark .bg-zinc-900\/40 { background-color: rgb(0 0 0 / 0.6); }

    /* Status colours mapped to the editorial palette. */
    .dark .bg-emerald-50 { background-color: rgb(var(--success) / 0.14); }
    .dark .border-emerald-200 { border-color: rgb(var(--success) / 0.35); }
    .dark .text-emerald-700, .dark .text-emerald-800 { color: rgb(var(--success)); }

    .dark .bg-red-50, .dark .bg-red-50\/60 { background-color: rgb(var(--danger) / 0.14); }
    .dark .border-red-100, .dark .border-red-200 { border-color: rgb(var(--danger) / 0.35); }
    .dark .text-red-600, .dark .text-red-700, .dark .text-red-800 { color: rgb(var(--danger)); }
    .dark .hover\:bg-red-50:hover { background-color: rgb(var(--danger) / 0.16); }
    .dark .hover\:text-red-700:hover { color: rgb(var(--danger)); }

    .dark .bg-amber-50 { background-color: rgb(var(--warning) / 0.14); }
    .dark .border-amber-200 { border-color: rgb(var(--warning) / 0.35); }
    .dark .text-amber-600, .dark .text-amber-700, .dark .text-amber-800 { color: rgb(var(--warning)); }
    .dark .hover\:bg-amber-50:hover { background-color: rgb(var(--warning) / 0.16); }

    .dark .bg-emerald-50\/60 { background-color: rgb(var(--success) / 0.10); }
    .dark .hover\:bg-emerald-50:hover { background-color: rgb(var(--success) / 0.16); }

    /* Tabular figures for operational data. */
    .font-mono, .tabular { font-variant-numeric: tabular-nums; }

    ::selection { background: rgb(var(--primary) / 0.18); }

    ::-webkit-scrollbar { width: 10px; height: 10px; }
    ::-webkit-scrollbar-thumb {
        background: rgb(var(--border));
        border-radius: 0;
        border: 2px solid transparent;
        background-clip: content-box;
    }
    ::-webkit-scrollbar-thumb:hover { background: rgb(var(--muted) / 0.6); background-clip: content-box; }
    ::-webkit-scrollbar-track { background: transparent; }

    @media (prefers-reduced-motion: reduce) {
        * { transition-duration: 0.01ms !important; animation-duration: 0.01ms !important; }
    }
</style>
