@props(['href' => '#', 'active' => false, 'icon' => null])

<a href="{{ $href }}" @class([
    'group flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium transition',
    'bg-primary/10 text-primary' => $active,
    'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' => ! $active,
])>
    @if ($icon)
        <x-icon :name="$icon" class="h-[18px] w-[18px] shrink-0" />
    @endif

    <span class="truncate">{{ $slot }}</span>
</a>
