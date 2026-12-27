@props(['variant' => 'info', 'dismissible' => true])

@php
    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger' => 'bi-exclamation-octagon-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        'info' => 'bi-info-circle-fill',
    ];
@endphp

<div {{ $attributes->class(['alert', "alert-{$variant}", 'alert-dismissible fade show' => $dismissible, 'd-flex align-items-start gap-2']) }}
     role="{{ $variant === 'danger' ? 'alert' : 'status' }}">
    <i class="bi {{ $icons[$variant] ?? $icons['info'] }} flex-shrink-0"></i>
    <div>{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    @endif
</div>
