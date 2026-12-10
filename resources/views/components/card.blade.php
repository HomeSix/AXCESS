{{--
    Editorial section: a top rule, a serif heading, an optional action, then content.
    No floating card, no shadow.
--}}
@props(['title' => null, 'description' => null])

<section {{ $attributes->merge(['class' => 'border-t border-border']) }}>
    @if ($title || $description || isset($header))
        <header class="flex flex-wrap items-end justify-between gap-x-6 gap-y-2 pb-3 pt-4">
            <div class="min-w-0">
                @if ($title)
                    <h3 class="font-display text-lg font-semibold leading-tight tracking-[-0.02em] text-fg">{{ $title }}</h3>
                @endif
                @if ($description)
                    <p class="mt-1 max-w-[60ch] text-sm leading-relaxed text-muted">{{ $description }}</p>
                @endif
            </div>
            {{ $header ?? '' }}
        </header>
    @endif

    <div class="pb-5 {{ ($title || $description || isset($header)) ? 'border-t border-border/60 pt-4' : 'pt-4' }}">
        {{ $slot }}
    </div>
</section>
