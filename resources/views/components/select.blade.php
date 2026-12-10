{{-- Usage: <x-select label="Role" name="role" :error="$e"><option .../></x-select> --}}
@props(['label' => null, 'name' => null, 'error' => null, 'hint' => null])

<div class="space-y-1.5">
    @if ($label)
        <label @if ($name) for="{{ $name }}" @endif
               class="block font-mono text-[10px] font-medium uppercase tracking-[0.14em] text-muted">
            {{ $label }}
        </label>
    @endif

    <select @if ($name) name="{{ $name }}" id="{{ $name }}" @endif
            {{ $attributes->merge([
                'class' => 'block w-full rounded-sm border bg-card px-3 py-2 text-[15px] text-fg transition focus:outline-none focus:ring-1 disabled:cursor-not-allowed disabled:bg-subtle disabled:opacity-60 '
                    .($error
                        ? 'border-danger focus:border-danger focus:ring-danger/30'
                        : 'border-border focus:border-primary focus:ring-primary/30'),
            ]) }}>
        {{ $slot }}
    </select>

    @if ($error)
        <p class="text-sm text-danger">{{ $error }}</p>
    @elseif ($hint)
        <p class="text-xs leading-relaxed text-muted">{{ $hint }}</p>
    @endif
</div>
