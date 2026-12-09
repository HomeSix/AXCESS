<x-layouts.app title="Settings">
    <div class="space-y-6">

        <p class="text-sm text-zinc-500">
            These values drive shift validation and the coverage engine directly — there is no second copy.
        </p>

        {{-- Scheduling rules --}}
        <x-card title="Scheduling rules" description="Applied to every branch unless a branch overrides them.">
            <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-3">
                    <x-input label="Default shift (min)" name="default_shift_minutes" type="number" min="60" max="1440"
                             :value="old('default_shift_minutes', $rule->default_shift_minutes)" required
                             :error="$errors->first('default_shift_minutes')" />

                    <x-input label="Break length (min)" name="break_minutes" type="number" min="0" max="240"
                             :value="old('break_minutes', $rule->break_minutes)" required
                             :error="$errors->first('break_minutes')" />

                    <x-input label="Minimum shift (min)" name="min_shift_minutes" type="number" min="60" max="1440"
                             :value="old('min_shift_minutes', $rule->min_shift_minutes)" required
                             :error="$errors->first('min_shift_minutes')" />

                    <x-input label="Maximum shift (min)" name="max_shift_minutes" type="number" min="60" max="1440"
                             :value="old('max_shift_minutes', $rule->max_shift_minutes)" required
                             :error="$errors->first('max_shift_minutes')" />

                    <x-input label="Max weekly (min)" name="max_weekly_minutes" type="number" min="0" max="10080"
                             :value="old('max_weekly_minutes', $rule->max_weekly_minutes)" required
                             hint="0 disables the weekly cap."
                             :error="$errors->first('max_weekly_minutes')" />

                    <x-input label="Minimum rest (min)" name="min_rest_minutes" type="number" min="0" max="1440"
                             :value="old('min_rest_minutes', $rule->min_rest_minutes)" required
                             hint="Rest required between shifts. 0 disables it."
                             :error="$errors->first('min_rest_minutes')" />
                </div>

                <x-button type="submit" size="sm">Save rules</x-button>
            </form>
        </x-card>

        {{-- Coverage requirements --}}
        <x-card title="Coverage requirements"
                description="Minimum working staff per position. Break minimum only applies while someone of that position is on break.">
            <form method="POST" action="{{ route('settings.requirements.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                @foreach ($branches as $branch)
                    <div>
                        <h4 class="mb-2 text-sm font-semibold text-zinc-900">{{ $branch->name }}</h4>

                        @forelse ($branch->staffingRequirements as $requirement)
                            <div class="mb-2 grid items-end gap-3 sm:grid-cols-3">
                                <div>
                                    <p class="text-xs text-zinc-500">
                                        {{ $requirement->position?->name ?? 'Unknown' }}
                                        <span class="text-zinc-400">
                                            ({{ $requirement->department?->name ?? 'branch-wide' }})
                                        </span>
                                    </p>
                                </div>

                                <x-input label="Normal minimum" name="requirements[{{ $requirement->id }}][normal_min]"
                                         type="number" min="0" max="20"
                                         :value="old('requirements.'.$requirement->id.'.normal_min', $requirement->normal_min)"
                                         :error="$errors->first('requirements.'.$requirement->id.'.normal_min')" />

                                <x-input label="Break minimum" name="requirements[{{ $requirement->id }}][break_min]"
                                         type="number" min="0" max="20"
                                         :value="old('requirements.'.$requirement->id.'.break_min', $requirement->break_min)"
                                         :error="$errors->first('requirements.'.$requirement->id.'.break_min')" />
                            </div>
                        @empty
                            <p class="text-sm text-zinc-500">No requirements configured.</p>
                        @endforelse
                    </div>
                @endforeach

                <x-button type="submit" size="sm">Save requirements</x-button>
            </form>
        </x-card>

        {{-- Position allowances --}}
        <x-card title="Position leave allowances" description="Default annual leave days per position. Individual staff can have an override.">
            <form method="POST" action="{{ route('settings.positions.update') }}">
                @csrf
                @method('PUT')

                <div class="divide-y divide-zinc-100">
                    @foreach ($positions as $position)
                        <div class="flex items-center justify-between gap-4 py-2.5">
                            <div>
                                <p class="text-sm font-medium text-zinc-900">{{ $position->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $position->is_clinical ? 'Clinical' : 'Non-clinical' }}</p>
                            </div>
                            <div class="w-32">
                                <input type="number" name="positions[{{ $position->id }}][leave_days]"
                                       min="0" max="365" required
                                       value="{{ old('positions.'.$position->id.'.leave_days', $position->leave_days) }}"
                                       class="block w-full rounded-md border border-zinc-300 px-3 py-2 text-sm shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3">
                    <x-button type="submit" size="sm">Save allowances</x-button>
                </div>
            </form>
        </x-card>

        {{-- Read-only reference --}}
        <x-card title="Shift templates" description="Provisioned per branch and read-only here.">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 text-xs uppercase tracking-wide text-zinc-500">
                            <th class="py-2 pr-4 font-medium">Branch</th>
                            <th class="py-2 pr-4 font-medium">Template</th>
                            <th class="py-2 pr-4 font-medium">Time</th>
                            <th class="py-2 font-medium">Break</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($templates as $template)
                            <tr>
                                <td class="py-2 pr-4 text-zinc-600">{{ $template->branch?->name }}</td>
                                <td class="py-2 pr-4 font-medium text-zinc-900">{{ $template->name }}</td>
                                <td class="py-2 pr-4 text-zinc-600">
                                    {{ substr((string) $template->start_time, 0, 5) }}–{{ substr((string) $template->end_time, 0, 5) }}
                                    @if ($template->crosses_midnight)
                                        <span class="text-xs text-amber-600">+1</span>
                                    @endif
                                </td>
                                <td class="py-2 text-zinc-600">{{ $template->break_minutes }} min</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>
