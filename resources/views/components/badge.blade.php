@props(['variant' => 'default'])

@php
    $variants = [
        'default' => 'border-transparent bg-fg text-bg',
        'secondary' => 'border-border text-muted',
        'success' => 'border-success/40 text-success',
        'warning' => 'border-amber-600/40 text-amber-700 dark:text-amber-400',
        'danger' => 'border-danger/40 text-danger',
        'accent' => 'border-accent/40 text-accent',
        'outline' => 'border-border text-fg-soft',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-sm border px-1.5 py-0.5 font-mono text-[10px] font-medium uppercase tracking-[0.12em] '.($variants[$variant] ?? $variants['default'])]) }}>
    {{ $slot }}
</span>
