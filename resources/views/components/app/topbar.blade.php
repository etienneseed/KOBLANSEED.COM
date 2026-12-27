@props(['title'])

@php($user = auth()->user())

<header class="app-topbar">
    <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar"
            aria-controls="appSidebar" aria-label="Open menu">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>

    <span class="topbar-title d-lg-none">{{ $title }}</span>

    <div class="dropdown ms-auto">
        <button class="btn user-menu-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                aria-label="Account menu for {{ $user->name }}">
            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="d-none d-sm-inline text-truncate user-menu-name">{{ $user->name }}</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li class="dropdown-header">
                <div class="fw-semibold text-body">{{ $user->name }}</div>
                <div class="small text-muted text-truncate">{{ $user->email }}</div>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <a class="dropdown-item" href="{{ route('password.edit') }}">
                    <i class="bi bi-shield-lock me-2" aria-hidden="true"></i>Change password
                </a>
            </li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item">
                        <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Log out
                    </button>
                </form>
            </li>
        </ul>
    </div>
</header>
