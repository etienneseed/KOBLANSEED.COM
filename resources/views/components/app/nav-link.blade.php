@props(['route', 'icon', 'active' => null])

@php($isActive = request()->routeIs(...(array) ($active ?? $route)))

<a href="{{ route($route) }}" @class(['sidebar-link', 'active' => $isActive]) @if ($isActive) aria-current="page" @endif>
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    <span>{{ $slot }}</span>
</a>
