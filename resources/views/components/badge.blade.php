@props(['variant' => 'default'])

@php
    $variants = [
        'default' => 'border-transparent bg-zinc-900 text-white',
        'secondary' => 'border-transparent bg-zinc-100 text-zinc-700',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-700',
        'danger' => 'border-red-200 bg-red-50 text-red-700',
        'outline' => 'border-zinc-300 text-zinc-700',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium '.($variants[$variant] ?? $variants['default'])]) }}>
    {{ $slot }}
</span>
