<x-layouts.guest title="Create an account" subtitle="Sign up to upload and share property photos and videos.">
    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf

        <x-form.input name="name" label="Full name" autocomplete="name" required autofocus />

        <x-form.input name="email" type="email" label="Email address" autocomplete="email" required />

        <x-form.password name="password" label="Password" autocomplete="new-password" required />
        <p class="form-text mt-n2 mb-3">At least 8 characters, with upper and lower case letters and a number.</p>

        <x-form.password name="password_confirmation" label="Confirm password" autocomplete="new-password" required />

        <x-button block icon="bi-person-plus">Sign up</x-button>
    </form>

    <x-slot:footer>
        Already have an account? <a href="{{ route('login') }}">Log in</a>
    </x-slot:footer>
</x-layouts.guest>
