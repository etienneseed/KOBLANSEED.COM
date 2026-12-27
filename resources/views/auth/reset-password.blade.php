<x-layouts.guest title="Reset your password" subtitle="Choose a new password for your account.">
    <form method="POST" action="{{ route('password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-form.input name="email" type="email" label="Email address" :value="$email" autocomplete="email" required
                      :readonly="filled($email)" />

        <x-form.password name="password" label="New password" autocomplete="new-password" required
                         help="At least 8 characters, with upper- and lowercase letters and a number."
                         :autofocus="filled($email)" />

        <x-form.password name="password_confirmation" label="Confirm new password" autocomplete="new-password" required />

        <x-button block icon="bi-check2-circle">Reset password</x-button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1"></i>Back to login</a>
    </x-slot:footer>
</x-layouts.guest>
