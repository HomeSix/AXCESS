<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                },
                colors: {
                    border: '#e4e4e7',
                    input: '#e4e4e7',
                    ring: '#0f766e',
                    background: '#ffffff',
                    foreground: '#09090b',
                    primary: {
                        DEFAULT: '#0f766e',
                        foreground: '#f0fdfa',
                        hover: '#115e59',
                    },
                    secondary: {
                        DEFAULT: '#f4f4f5',
                        foreground: '#18181b',
                        hover: '#e4e4e7',
                    },
                    muted: {
                        DEFAULT: '#f4f4f5',
                        foreground: '#71717a',
                    },
                    destructive: {
                        DEFAULT: '#dc2626',
                        foreground: '#fef2f2',
                        hover: '#b91c1c',
                    },
                    card: {
                        DEFAULT: '#ffffff',
                        foreground: '#09090b',
                    },
                },
                borderRadius: {
                    lg: '0.5rem',
                    md: 'calc(0.5rem - 2px)',
                    sm: 'calc(0.5rem - 4px)',
                },
                boxShadow: {
                    card: '0 1px 2px 0 rgb(0 0 0 / 0.04), 0 1px 3px 0 rgb(0 0 0 / 0.06)',
                },
            },
        },
    };
</script>

<style>
    [x-cloak] { display: none !important; }

    ::-webkit-scrollbar { width: 10px; height: 10px; }
    ::-webkit-scrollbar-thumb {
        background: #d4d4d8;
        border-radius: 9999px;
        border: 2px solid transparent;
        background-clip: content-box;
    }
    ::-webkit-scrollbar-track { background: transparent; }
</style>
