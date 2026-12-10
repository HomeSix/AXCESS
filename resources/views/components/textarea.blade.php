@props(['label' => 'Notes'])

<div>
    <label for="notes" class="mb-1.5 block font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-muted">{{ $label }}</label>
    <textarea {{ $attributes->merge(['id' => 'notes', 'name' => 'notes', 'rows' => 2,
        'class' => 'block w-full rounded-sm border border-border bg-card px-3 py-2 text-[15px] text-fg transition placeholder:text-muted/60 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary/30']) }}>{{ $slot }}</textarea>
</div>
