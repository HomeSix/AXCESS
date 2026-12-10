@props(['href' => '#', 'active' => false, 'icon' => null])

<a href="{{ $href }}" @class([
    'group flex items-center gap-3 border-l-2 py-2 pl-3 pr-2 text-[11px] font-mono font-medium uppercase tracking-[0.12em] transition-colors',
    'border-primary text-fg' => $active,
    'border-transparent text-muted hover:border-border hover:text-fg' => ! $active,
])>
    @if ($icon)
        <x-icon :name="$icon" @class(['h-4 w-4 shrink-0', 'text-primary' => $active, 'text-muted group-hover:text-fg' => ! $active]) />
    @endif

    <span class="truncate">{{ $slot }}</span>
</a>
