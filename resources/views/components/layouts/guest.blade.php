@props(['title', 'subtitle' => null])

<x-layouts.base :title="$title" body-class="auth-body">
    <main class="auth-wrapper">
        <div class="auth-container">
            <x-brand.logo variant="auth" class="auth-brand" eager />

            <div class="card auth-card">
                <div class="card-body">
                    <h1 class="auth-title">{{ $title }}</h1>
                    @if ($subtitle)
                        <p class="auth-subtitle">{{ $subtitle }}</p>
                    @endif

                    <x-alerts />

                    {{ $slot }}
                </div>
            </div>

            @isset($footer)
                <div class="auth-footer">{{ $footer }}</div>
            @endisset
        </div>
    </main>
</x-layouts.base>
