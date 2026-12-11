@props(['href' => '#', 'active' => false, 'icon' => null, 'index' => null])

<a href="{{ $href }}" @class([
    'group flex items-center gap-3 border-l-2 py-2 pl-3 pr-2 font-mono text-[11px] font-medium uppercase tracking-[0.12em] transition-colors',
    'border-rail-fg bg-rail-fg text-rail' => $active,
    'border-transparent text-rail-fg/55 hover:border-rail-fg/40 hover:text-rail-fg' => ! $active,
])>
    @if ($icon)
        <x-icon :name="$icon" @class(['h-4 w-4 shrink-0', 'text-rail' => $active, 'text-rail-fg/50 group-hover:text-rail-fg' => ! $active]) />
    @endif

    <span class="truncate">{{ $slot }}</span>

    @if ($index)
        <span @class([
            'ml-auto font-mono text-[9px] tabular',
            'text-rail/50' => $active,
            'text-rail-fg/30' => ! $active,
        ])>{{ $index }}</span>
    @endif
</a>
