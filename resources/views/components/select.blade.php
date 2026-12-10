{{-- Usage: <x-select label="Role" name="role" :error="$e"><option .../></x-select> --}}
@props(['label' => null, 'name' => null, 'error' => null, 'hint' => null])

<div class="space-y-1.5">
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif class="block text-sm font-medium text-fg-soft">
            {{ $label }}
        </label>
    @endif

    <select @if ($name) name="{{ $name }}" id="{{ $name }}" @endif
            {{ $attributes->merge([
                'class' => 'block w-full rounded-md border bg-card px-3 py-2 text-sm text-fg shadow-sm transition focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:bg-subtle disabled:opacity-60 '
                    .($error
                        ? 'border-danger focus:border-danger focus:ring-danger/15'
                        : 'border-border focus:border-primary focus:ring-primary/15'),
            ]) }}>
        {{ $slot }}
    </select>

    @if ($error)
        <p class="text-sm text-danger">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
