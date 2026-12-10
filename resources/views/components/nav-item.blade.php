@props(['href' => '#', 'active' => false, 'icon' => null])

<a href="{{ $href }}" @class([
    'group flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition',
    'bg-primary/12 text-primary shadow-sm' => $active,
    'text-muted hover:bg-subtle hover:text-fg' => ! $active,
])>
    @if ($icon)
        <x-icon :name="$icon" @class(['h-[18px] w-[18px] shrink-0', 'text-primary' => $active]) />
    @endif

    <span class="truncate">{{ $slot }}</span>
</a>
