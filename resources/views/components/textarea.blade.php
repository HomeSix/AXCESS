@props(['label' => 'Notes'])

<div>
    <label for="notes" class="mb-1.5 block text-sm font-medium text-fg-soft">{{ $label }}</label>
    <textarea {{ $attributes->merge(['id' => 'notes', 'name' => 'notes', 'rows' => 2,
        'class' => 'block w-full rounded-md border border-border bg-card px-3 py-2 text-sm text-fg shadow-sm transition placeholder:text-muted focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15']) }}>{{ $slot }}</textarea>
</div>
