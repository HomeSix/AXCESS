<x-layouts.guest title="Sign in">
    <div x-data="{ fill(email) { $refs.email.value = email; $refs.password.value = 'password'; } }">

        <div class="mb-6 text-center">
            <h1 class="text-2xl font-semibold">Welcome to AXCESS</h1>
            <p class="mt-1 text-sm opacity-70">Sign in to continue</p>
        </div>

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div>
                <label for="email">Email</label>
                <input x-ref="email" id="email" name="email" type="email" value="{{ old('email') }}"
                       required autofocus autocomplete="username">
                @error('email')
                    <p>{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password">Password</label>
                <input x-ref="password" id="password" name="password" type="password"
                       required autocomplete="current-password">
                @error('password')
                    <p>{{ $message }}</p>
                @enderror
            </div>

            <div>
                <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                <label for="remember">Remember me</label>
            </div>

            <button type="submit">Sign in</button>
        </form>

        <div class="mt-8">
            <p class="text-xs font-medium uppercase tracking-wide opacity-60">Demo accounts</p>

            <div class="mt-2">
                @foreach ([
                    ['Admin', 'admin@axcess.test'],
                    ['Manager', 'manager@axcess.test'],
                    ['Staff', 'doctor1@axcess.test'],
                ] as [$label, $email])
                    <button type="button" @click="fill('{{ $email }}')">
                        {{ $label }} — {{ $email }}
                    </button>
                @endforeach
            </div>

            <p class="mt-2 text-xs opacity-60">Password: password</p>
        </div>

    </div>
</x-layouts.guest>
