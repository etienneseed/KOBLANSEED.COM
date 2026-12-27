<x-layouts.guest title="Forgot your password?"
                 subtitle="Enter your email address and we will send you a link to reset your password.">
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <x-form.input name="email" type="email" label="Email address" autocomplete="email" required autofocus />

        <x-button block icon="bi-envelope">Email password reset link</x-button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1"></i>Back to login</a>
    </x-slot:footer>
</x-layouts.guest>
