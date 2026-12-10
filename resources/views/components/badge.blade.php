@props(['variant' => 'default'])

@php
    $variants = [
        'default' => 'bg-fg text-bg',
        'secondary' => 'bg-subtle text-fg-soft border border-border',
        'success' => 'bg-primary/12 text-primary',
        'warning' => 'bg-amber-500/12 text-amber-700 dark:text-amber-300',
        'danger' => 'bg-danger/12 text-danger',
        'accent' => 'bg-accent/12 text-accent',
        'outline' => 'border border-border text-fg-soft',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold '.($variants[$variant] ?? $variants['default'])]) }}>
    {{ $slot }}
</span>
