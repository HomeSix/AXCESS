@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'href' => null])

@php
    $base = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-sm font-mono font-medium uppercase tracking-[0.12em] transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-2 focus-visible:ring-offset-bg disabled:pointer-events-none disabled:opacity-50';

    $variants = [
        'primary' => 'bg-primary text-primary-foreground hover:bg-primary-hover',
        'secondary' => 'border border-border bg-transparent text-fg-soft hover:border-fg hover:text-fg',
        'outline' => 'border border-border text-fg hover:bg-subtle',
        'ghost' => 'text-muted hover:text-fg hover:underline underline-offset-4 decoration-1',
        'destructive' => 'border border-danger text-danger hover:bg-danger/10',
    ];

    $sizes = [
        'sm' => 'h-8 px-3 text-[10px]',
        'md' => 'h-9 px-4 text-[11px]',
        'lg' => 'h-11 px-5 text-[11px]',
        'icon' => 'h-9 w-9',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
