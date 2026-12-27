<x-layouts.guest title="Sign in" subtitle="Welcome back. Sign in to continue to your dashboard.">
    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <x-form.input name="email" type="email" label="Email address" autocomplete="email" required autofocus />

        <x-form.password name="password" label="Password" autocomplete="current-password" required>
            <x-slot:label-action>
                <a href="{{ route('password.request') }}" class="small">Forgot password?</a>
            </x-slot:label-action>
        </x-form.password>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
            <label class="form-check-label" for="remember">Remember me</label>
        </div>

        <x-button block icon="bi-box-arrow-in-right">Log in</x-button>
    </form>

    <x-slot:footer>
        Don't have an account? <a href="{{ route('register') }}">Sign up</a>
    </x-slot:footer>
</x-layouts.guest>
