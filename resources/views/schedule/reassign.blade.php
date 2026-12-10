<x-layouts.app title="Reassign shift">
    <div class="mx-auto max-w-lg">
        <x-card>
            <div class="mb-5">
                <h2 class="text-lg font-semibold tracking-tight">Reassign shift</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    {{ $shift->user?->name }} · {{ $shift->starts_at->format('D j M, H:i') }}–{{ $shift->ends_at->format('H:i') }}
                </p>
            </div>

            <div class="mb-5 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                The original shift will be cancelled, a shift will be created for the replacement,
                and the change will be recorded.
            </div>

            <form method="POST" action="{{ route('schedule.reassign.store', $shift) }}" class="space-y-4">
                @csrf

                @if ($errors->any())
                    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <x-select label="Replacement" name="replacement_user_id" :error="$errors->first('replacement_user_id')">
                    <option value="">— Choose staff —</option>
                    @foreach ($candidates as $candidate)
                        <option value="{{ $candidate->id }}" @selected((int) old('replacement_user_id') === $candidate->id)>
                            {{ $candidate->name }}@if ($candidate->position) · {{ $candidate->position->name }}@endif
                        </option>
                    @endforeach
                </x-select>

                <x-textarea label="Reason">{{ old('reason') }}</x-textarea>

                <div class="flex items-center gap-2 pt-1">
                    <x-button type="submit">Reassign shift</x-button>
                    <x-button variant="ghost" :href="route('schedule.index', ['week' => $shift->starts_at->toDateString(), 'branch' => $shift->branch_id])">Cancel</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
