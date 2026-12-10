@props(['label' => 'Notes'])

<div>
    <label for="notes" class="mb-1.5 block text-sm font-medium text-zinc-900">{{ $label }}</label>
    <textarea {{ $attributes->merge(['id' => 'notes', 'name' => 'notes', 'rows' => 2,
        'class' => 'block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20']) }}>{{ $slot }}</textarea>
</div>
