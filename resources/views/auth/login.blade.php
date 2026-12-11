<x-layouts.guest title="Sign in">
    <div x-data="{ fill(email) { $refs.email.value = email; $refs.password.value = 'password'; } }"
         class="border border-border border-l-2 border-l-primary bg-card shadow-lift">

        {{-- Block header --}}
        <div class="flex items-center justify-between border-b border-border px-5 py-2.5">
            <p class="font-mono text-[9px] font-medium uppercase tracking-[0.2em] text-fg">Shift access</p>
            <p class="font-mono text-[9px] uppercase tracking-[0.14em] text-muted tabular">08:00–22:00</p>
        </div>

        <div class="px-5 py-6">
            <h2 class="font-display text-[1.9rem] font-semibold leading-[1.05] tracking-[-0.03em] text-fg">Welcome back</h2>
            <p class="mt-1.5 text-[13px] leading-relaxed text-muted">Sign in to open today's board.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-5">
                @csrf

                <div class="border-t border-border">
                    <div class="grid grid-cols-[4rem_1fr] items-baseline gap-x-3 border-b border-border/60 py-3.5">
                        <label for="email" class="font-mono text-[9px] font-medium uppercase tracking-[0.16em] text-muted">Email</label>
                        <div class="min-w-0">
                            <input x-ref="email" id="email" name="email" type="email"
                                   value="{{ old('email') }}" required autofocus autocomplete="username"
                                   placeholder="you@clinic.test"
                                   class="w-full border-0 bg-transparent p-0 font-display text-[17px] text-fg placeholder:font-sans placeholder:text-[13px] placeholder:text-muted/50 focus:outline-none focus:ring-0">
                            @error('email')
                                <p class="mt-1 text-[12px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-[4rem_1fr] items-baseline gap-x-3 border-b border-border/60 py-3.5">
                        <label for="password" class="font-mono text-[9px] font-medium uppercase tracking-[0.16em] text-muted">Password</label>
                        <div class="min-w-0">
                            <input x-ref="password" id="password" name="password" type="password"
                                   required autocomplete="current-password" placeholder="••••••••"
                                   class="w-full border-0 bg-transparent p-0 font-display text-[17px] text-fg placeholder:font-sans placeholder:text-[13px] placeholder:text-muted/50 focus:outline-none focus:ring-0">
                            @error('password')
                                <p class="mt-1 text-[12px] text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-[4rem_1fr] items-baseline gap-x-3 py-2.5">
                        <span class="font-mono text-[9px] uppercase tracking-[0.16em] text-muted">Session</span>
                        <label class="flex items-center gap-2 text-[12px] text-fg-soft">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                                   class="h-3.5 w-3.5 rounded-sm border-border bg-card text-primary focus:ring-primary/30">
                            Keep me signed in
                        </label>
                    </div>
                </div>

                <button type="submit"
                        class="mt-4 flex h-11 w-full items-center justify-between border border-fg bg-fg px-4 font-mono text-[10px] font-medium uppercase tracking-[0.18em] text-bg transition-colors hover:border-primary hover:bg-primary hover:text-primary-foreground">
                    <span>Sign in</span>
                    <span aria-hidden="true">→</span>
                </button>
            </form>

            @if (filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
                <a href="{{ route('auth.google.redirect') }}"
                   class="mt-2.5 flex h-10 w-full items-center justify-center gap-2 border border-border bg-card font-mono text-[9px] font-medium uppercase tracking-[0.16em] text-fg-soft transition hover:border-fg hover:text-fg">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1Z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.65l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23Z"/>
                        <path fill="#FBBC05" d="M5.84 14.11a6.6 6.6 0 0 1 0-4.22V7.05H2.18a11 11 0 0 0 0 9.9l3.66-2.84Z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15A11 11 0 0 0 2.18 7.05l3.66 2.84C6.71 7.3 9.14 5.38 12 5.38Z"/>
                    </svg>
                    Continue with Google
                </a>
            @endif
        </div>

        {{-- Demo strip --}}
        <div class="border-t border-border bg-subtle/40 px-5 py-3">
            <div class="flex items-baseline justify-between">
                <p class="font-mono text-[8px] font-medium uppercase tracking-[0.22em] text-muted">Demo accounts</p>
                <p class="font-mono text-[8px] uppercase tracking-[0.14em] text-muted/70">password</p>
            </div>

            <div class="mt-1.5 divide-y divide-border/50">
                @foreach ([
                    ['Admin', 'admin@axcess.test'],
                    ['Manager', 'manager@axcess.test'],
                    ['Staff', 'doctor1@axcess.test'],
                ] as [$label, $email])
                    <button type="button" @click="fill('{{ $email }}')"
                            class="grid w-full grid-cols-[4rem_1fr] items-baseline gap-x-3 py-1.5 text-left transition-colors hover:text-primary">
                        <span class="font-mono text-[9px] uppercase tracking-[0.12em] text-muted">{{ $label }}</span>
                        <span class="font-mono text-[10px] text-fg-soft">{{ $email }}</span>
                    </button>
                @endforeach
            </div>
        </div>

    </div>
</x-layouts.guest>
