{{--
    Shared branch form fields.
    Expects: $branch (existing or new Branch instance).
--}}
@php
    $isEdit = $branch->exists;
    $opensAt = old('opens_at', substr((string) $branch->opens_at, 0, 5));
    $closesAt = old('closes_at', substr((string) $branch->closes_at, 0, 5));
    $is24Hours = old('is_24_hours', $branch->is_24_hours);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('branches.update', $branch) : route('branches.store') }}"
      class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-input label="Name" name="name" :value="old('name', $branch->name)" required autofocus
             :error="$errors->first('name')" />

    <x-input label="Code" name="code" :value="old('code', $branch->code)" required
             hint="Uppercase letters, numbers, dashes or underscores." placeholder="e.g. SOUTH"
             :error="$errors->first('code')" />

    <x-input label="Address / location" name="address" :value="old('address', $branch->address)"
             placeholder="e.g. 12 Jalan Utama, Muar" :error="$errors->first('address')" />

    <div x-data="{ allDay: {{ $is24Hours ? 'true' : 'false' }} }" class="space-y-3">
        <label class="flex items-center gap-2 text-sm text-zinc-700">
            <input type="checkbox" name="is_24_hours" value="1" x-model="allDay" @checked($is24Hours)
                   class="h-4 w-4 rounded border-zinc-300 text-primary focus:ring-primary">
            Open 24 hours
        </label>

        <div class="grid grid-cols-2 gap-4 transition" :class="allDay ? 'pointer-events-none opacity-40' : ''">
            <x-input label="Opens at" name="opens_at" type="time" :value="$opensAt"
                     :error="$errors->first('opens_at')" />
            <x-input label="Closes at" name="closes_at" type="time" :value="$closesAt"
                     :error="$errors->first('closes_at')" />
        </div>
    </div>

    <div class="flex items-center gap-2 pt-2">
        <x-button type="submit">{{ $isEdit ? 'Save changes' : 'Create branch' }}</x-button>
        <x-button variant="ghost" :href="route('dashboard')">Cancel</x-button>
    </div>
</form>
