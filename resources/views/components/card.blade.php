{{-- Usage: <x-card>...</x-card> or <x-card title="..." description="...">...</x-card> --}}
@props(['title' => null, 'description' => null])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-border bg-card shadow-card']) }}>
    @if ($title || $description || isset($header))
        <div class="flex items-start justify-between gap-4 border-b border-border px-5 py-4">
            <div class="min-w-0">
                @if ($title)
                    <h3 class="font-display text-[15px] font-semibold tracking-tight text-fg">{{ $title }}</h3>
                @endif
                @if ($description)
                    <p class="mt-0.5 text-sm text-muted">{{ $description }}</p>
                @endif
            </div>
            {{ $header ?? '' }}
        </div>
    @endif

    <div class="px-5 py-4">
        {{ $slot }}
    </div>
</div>
