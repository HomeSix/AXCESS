{{-- Usage: <x-select label="Role" name="role" :error="$e"><option .../></x-select> --}}
@props(['label' => null, 'name' => null, 'error' => null, 'hint' => null])

<div class="space-y-1.5">
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif class="block text-sm font-medium text-zinc-900">
            {{ $label }}
        </label>
    @endif

    <select @if ($name) name="{{ $name }}" id="{{ $name }}" @endif
            {{ $attributes->merge([
                'class' => 'block w-full rounded-md border bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm transition focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-zinc-50 disabled:opacity-60 '
                    .($error
                        ? 'border-destructive focus:border-destructive focus:ring-destructive/20'
                        : 'border-zinc-300 focus:border-primary focus:ring-primary/20'),
            ]) }}>
        {{ $slot }}
    </select>

    @if ($error)
        <p class="text-sm text-destructive">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs text-zinc-500">{{ $hint }}</p>
    @endif
</div>
