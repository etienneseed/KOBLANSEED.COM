@props(['title', 'subtitle' => null])

<x-layouts.base :title="$title" body-class="app-body">
    <div class="app-shell">
        <x-app.sidebar />

        <div class="app-main">
            <x-app.topbar :title="$title" />

            <main class="app-content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="page-subtitle">{{ $subtitle }}</p>
                        @endif
                    </div>
                    @isset($actions)
                        <div class="page-actions">{{ $actions }}</div>
                    @endisset
                </div>

                <x-alerts />

                {{ $slot }}
            </main>

            <footer class="app-footer">
                &copy; {{ now()->year }} {{ config('app.name') }}
            </footer>
        </div>
    </div>

    <x-media.lightbox />
</x-layouts.base>
