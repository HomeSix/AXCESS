<x-layouts.guest title="Sign in">
    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}"
                   required autofocus autocomplete="username">
            @error('email')
                <p>{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password">Password</label>
            <input id="password" name="password" type="password"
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
</x-layouts.guest>
