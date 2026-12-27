<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-labelledby="appSidebarLabel">
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="sidebar-brand" id="appSidebarLabel">
            <x-app.logo />
            <span>{{ config('app.name') }}</span>
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas"
                data-bs-target="#appSidebar" aria-label="Close menu"></button>
    </div>

    <nav class="sidebar-nav" aria-label="Main navigation">
        @foreach (config('navigation.sidebar', []) as $section)
            @php($items = array_filter($section['items'], fn ($item) => ! isset($item['can']) || auth()->user()?->can($item['can'])))
            @continue(empty($items))
            <p class="sidebar-heading">{{ $section['heading'] }}</p>
            @foreach ($items as $item)
                <x-app.nav-link :route="$item['route']" :icon="$item['icon']" :active="$item['active'] ?? null">
                    {{ $item['label'] }}
                </x-app.nav-link>
            @endforeach
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-link w-100">
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>
