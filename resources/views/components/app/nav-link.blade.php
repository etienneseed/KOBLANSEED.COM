@props(['route', 'icon'])

@php($active = request()->routeIs($route))

<a href="{{ route($route) }}" @class(['sidebar-link', 'active' => $active]) @if ($active) aria-current="page" @endif>
    <i class="bi {{ $icon }}"></i>
    <span>{{ $slot }}</span>
</a>
