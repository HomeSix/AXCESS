<x-layouts.app title="Change password">
    <div class="mx-auto max-w-lg">
        <section>
            <header class="border-b border-border pb-3">
                <h2 class="font-display text-2xl font-semibold tracking-[-0.03em] text-fg">Change password</h2>
                <p class="mt-1 text-sm text-muted">Signed in as {{ auth()->user()->email }}.</p>
            </header>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-5 pt-5">
                @csrf
                @method('PUT')

                <x-input label="Current password" name="current_password" type="password"
                         required autocomplete="current-password"
                         :error="$errors->first('current_password')" />

                <x-input label="New password" name="password" type="password"
                         required autocomplete="new-password"
                         hint="At least 8 characters."
                         :error="$errors->first('password')" />

                <x-input label="Confirm new password" name="password_confirmation" type="password"
                         required autocomplete="new-password" />

                <x-button type="submit">Save password</x-button>
            </form>
        </section>
    </div>
</x-layouts.app>
