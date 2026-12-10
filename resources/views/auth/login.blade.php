<x-layouts.guest title="Sign in">
    <div x-data="{ fill(email) { $refs.email.value = email; $refs.password.value = 'password'; } }">

        <div>
            <h1 class="font-display text-[2rem] font-semibold leading-[1.05] tracking-[-0.03em] text-fg">Welcome back</h1>
            <p class="mt-2 text-sm leading-relaxed text-muted">Use your AXCESS account to continue.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
            @csrf

            <x-input x-ref="email" label="Email" name="email" type="email"
                     :value="old('email')" required autofocus autocomplete="username"
                     placeholder="you@clinic.test"
                     :error="$errors->first('email')" />

            <x-input x-ref="password" label="Password" name="password" type="password"
                     required autocomplete="current-password" placeholder="••••••••"
                     :error="$errors->first('password')" />

            <label class="flex items-center gap-2 text-sm text-fg-soft">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                       class="h-4 w-4 rounded-sm border-border text-primary focus:ring-primary/30">
                Remember me
            </label>

            <x-button type="submit" size="lg" class="w-full">Sign in</x-button>
        </form>

        @if (filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
            <div class="my-6 flex items-center gap-3">
                <span class="h-px flex-1 bg-border"></span>
                <span class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">or</span>
                <span class="h-px flex-1 bg-border"></span>
            </div>

            <a href="{{ route('auth.google.redirect') }}"
               class="flex h-11 w-full items-center justify-center gap-2 border border-border bg-card font-mono text-[11px] font-medium uppercase tracking-[0.12em] text-fg-soft transition hover:border-fg hover:text-fg">
                <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1Z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.65l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23Z"/>
                    <path fill="#FBBC05" d="M5.84 14.11a6.6 6.6 0 0 1 0-4.22V7.05H2.18a11 11 0 0 0 0 9.9l3.66-2.84Z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15A11 11 0 0 0 2.18 7.05l3.66 2.84C6.71 7.3 9.14 5.38 12 5.38Z"/>
                </svg>
                Continue with Google
            </a>
        @endif

        <div class="mt-8 border-t border-border pt-4">
            <p class="font-mono text-[9px] font-medium uppercase tracking-[0.22em] text-muted">Demo accounts</p>

            <div class="mt-2 divide-y divide-border/60">
                @foreach ([
                    ['Admin', 'admin@axcess.test'],
                    ['Manager', 'manager@axcess.test'],
                    ['Staff', 'doctor1@axcess.test'],
                ] as [$label, $email])
                    <button type="button" @click="fill('{{ $email }}')"
                            class="flex w-full items-baseline justify-between py-1.5 text-left transition hover:text-primary">
                        <span class="text-[13px] font-medium text-fg-soft">{{ $label }}</span>
                        <span class="font-mono text-[10px] text-muted">{{ $email }}</span>
                    </button>
                @endforeach
            </div>

            <p class="mt-2 font-mono text-[10px] text-muted">Password: <span class="text-fg-soft">password</span></p>
        </div>

    </div>
</x-layouts.guest>
