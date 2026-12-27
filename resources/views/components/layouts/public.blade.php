@props(['title', 'subtitle' => null, 'icon' => null])

<x-layouts.base :title="$title" :icon="$icon" body-class="public-body">
    <nav class="navbar navbar-expand-md public-navbar" aria-label="Site navigation">
        <div class="container">
            <x-brand.logo variant="header" class="navbar-brand" eager />
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav"
                    aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav me-auto">
                    @foreach (['home' => 'Home', 'gallery.photos' => 'Photo gallery', 'gallery.videos' => 'Video gallery'] as $route => $label)
                        <li class="nav-item">
                            <a @class(['nav-link', 'active' => request()->routeIs($route)]) href="{{ route($route) }}"
                               @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
                @auth
                    <a class="btn btn-primary btn-sm" href="{{ route('dashboard') }}">
                        <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i>Dashboard
                    </a>
                @else
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('login') }}">
                            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Log in
                        </a>
                        <a class="btn btn-accent btn-sm" href="{{ route('register') }}">
                            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Sign up
                        </a>
                    </div>
                @endauth
            </div>
        </div>
    </nav>

    <main class="public-content">
        <div class="container">
            @isset($hero)
                {{ $hero }}
            @else
                <div class="page-header">
                    <div>
                        <h1 class="page-title">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="page-subtitle">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>
            @endisset

            {{ $slot }}
        </div>
    </main>

    <x-brand.footer />

    <x-media.lightbox />
</x-layouts.base>
