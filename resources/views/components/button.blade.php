@props(['variant' => 'primary', 'icon' => null, 'block' => false])

<button {{ $attributes->merge(['type' => 'submit'])->class(['btn', "btn-{$variant}", 'w-100' => $block]) }}>
    @if ($icon)
        <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</button>
