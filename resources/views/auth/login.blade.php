<x-layouts.guest title="Sign in">
    <div x-data="{ fill(email) { $refs.email.value = email; $refs.password.value = 'password'; } }">

        <div class="space-y-1 text-center">
            <h1 class="text-xl font-semibold tracking-tight">Welcome back</h1>
            <p class="text-sm text-zinc-500">Sign in to your AXCESS account.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf

            <x-input x-ref="email" label="Email" name="email" type="email"
                     :value="old('email')" required autofocus autocomplete="username"
                     :error="$errors->first('email')" />

            <x-input x-ref="password" label="Password" name="password" type="password"
                     required autocomplete="current-password"
                     :error="$errors->first('password')" />

            <label class="flex items-center gap-2 text-sm text-zinc-600">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                       class="h-4 w-4 rounded border-zinc-300 text-primary focus:ring-primary">
                Remember me
            </label>

            <x-button type="submit" class="w-full">Sign in</x-button>
        </form>

        @if (filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
            <div class="my-5 flex items-center gap-3">
                <span class="h-px flex-1 bg-zinc-200"></span>
                <span class="text-xs text-zinc-400">or</span>
                <span class="h-px flex-1 bg-zinc-200"></span>
            </div>

            <a href="{{ route('auth.google.redirect') }}"
               class="flex h-9 w-full items-center justify-center gap-2 rounded-md border border-zinc-300 bg-white text-sm font-medium text-zinc-700 transition hover:bg-zinc-50">
                <svg class="h-4 w-4" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1Z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.65l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23Z"/>
                    <path fill="#FBBC05" d="M5.84 14.11a6.6 6.6 0 0 1 0-4.22V7.05H2.18a11 11 0 0 0 0 9.9l3.66-2.84Z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15A11 11 0 0 0 2.18 7.05l3.66 2.84C6.71 7.3 9.14 5.38 12 5.38Z"/>
                </svg>
                Continue with Google
            </a>
        @endif

        <div class="mt-6 rounded-lg border border-dashed border-zinc-300 bg-zinc-50 p-3">
            <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">Demo accounts</p>

            <div class="mt-2 space-y-1">
                @foreach ([
                    ['Admin', 'admin@axcess.test'],
                    ['Manager', 'manager@axcess.test'],
                    ['Staff', 'doctor1@axcess.test'],
                ] as [$label, $email])
                    <button type="button" @click="fill('{{ $email }}')"
                            class="flex w-full items-center justify-between rounded px-1.5 py-1 text-left text-sm text-zinc-600 transition hover:bg-white">
                        <span>{{ $label }}</span>
                        <span class="font-mono text-xs text-zinc-400">{{ $email }}</span>
                    </button>
                @endforeach
            </div>

            <p class="mt-2 text-xs text-zinc-400">Password: <span class="font-mono">password</span></p>
        </div>

    </div>
</x-layouts.guest>
