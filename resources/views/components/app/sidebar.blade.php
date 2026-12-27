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
        <p class="sidebar-heading">Main</p>
        <x-app.nav-link route="dashboard" icon="bi-grid-1x2">Dashboard</x-app.nav-link>

        <p class="sidebar-heading">Account</p>
        <x-app.nav-link route="password.edit" icon="bi-shield-lock">Change password</x-app.nav-link>
    </nav>

    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar-link w-100">
                <i class="bi bi-box-arrow-right"></i>
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>
