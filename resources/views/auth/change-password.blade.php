<x-layouts.app title="Change password" subtitle="Use a strong password that you do not use anywhere else.">
    <div class="row">
        <div class="col-12 col-lg-8 col-xl-6">
            <div class="card">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('password.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <x-form.password name="current_password" label="Current password" autocomplete="current-password"
                                         required autofocus />

                        <x-form.password name="password" label="New password" autocomplete="new-password" required
                                         help="At least 8 characters, with upper- and lowercase letters and a number." />

                        <x-form.password name="password_confirmation" label="Confirm new password"
                                         autocomplete="new-password" required />

                        <div class="d-flex flex-column flex-sm-row gap-2 mt-4">
                            <x-button icon="bi-check2">Update password</x-button>
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
