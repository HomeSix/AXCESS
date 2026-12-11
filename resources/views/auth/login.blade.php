<x-layouts.guest title="Sign in">
    <div x-data="{ fill(email) { $refs.email.value = email; $refs.password.value = 'password'; } }">

        <div class="mb-6 flex flex-col items-center text-center">
            <div class="flex w-full items-center justify-center rounded-lg border border-border bg-card px-4 py-3">
                <img src="{{ asset('images/brand/logo-dark.png') }}" alt="AXCESS" class="h-12 w-auto dark:hidden">
                <img src="{{ asset('images/brand/logo-light.png') }}" alt="AXCESS" class="hidden h-12 w-auto dark:block">
            </div>
            <h1 class="mt-5 text-2xl font-semibold">Welcome to AXCESS</h1>
            <p class="mt-1 text-sm opacity-70">Sign in to continue</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <input x-ref="email" id="email" name="email" type="email" value="{{ old('email') }}"
                       required autofocus autocomplete="username"
                       placeholder="Email"
                       aria-label="Email"
                       class="block w-full rounded-lg border border-border bg-card px-4 py-2.5 text-sm shadow-sm outline-none transition placeholder:text-muted/60 focus:border-primary focus:ring-2 focus:ring-primary/20">
                @error('email')
                    <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <input x-ref="password" id="password" name="password" type="password"
                       required autocomplete="current-password"
                       placeholder="Password"
                       aria-label="Password"
                       class="block w-full rounded-lg border border-border bg-card px-4 py-2.5 text-sm shadow-sm outline-none transition placeholder:text-muted/60 focus:border-primary focus:ring-2 focus:ring-primary/20">
                @error('password')
                    <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm opacity-80">
                <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))
                       class="h-4 w-4 rounded border-border text-primary focus:ring-primary/30">
                Remember me
            </label>

            <button type="submit"
                    class="w-full rounded-lg bg-fg px-4 py-2.5 text-sm font-semibold text-bg shadow-md transition duration-150 hover:-translate-y-0.5 hover:bg-fg/90 hover:shadow-lg active:translate-y-0 active:shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg/30 focus-visible:ring-offset-2 focus-visible:ring-offset-bg">
                Sign in
            </button>
        </form>

        <div class="mt-8">
            <p class="text-xs font-medium uppercase tracking-wide opacity-60">Demo accounts</p>

            <div class="mt-2 space-y-1">
                @foreach ([
                    ['Admin', 'admin@axcess.test'],
                    ['Manager', 'manager@axcess.test'],
                    ['Staff', 'doctor1@axcess.test'],
                ] as [$label, $email])
                    <button type="button" @click="fill('{{ $email }}')"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm transition hover:bg-subtle">
                        <span class="font-medium">{{ $label }}</span>
                        <span class="text-xs opacity-60">{{ $email }}</span>
                    </button>
                @endforeach
            </div>

            <p class="mt-2 text-xs opacity-60">Password: password</p>
        </div>

    </div>
</x-layouts.guest>
