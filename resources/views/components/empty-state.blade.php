@props(['icon' => 'bi-inbox', 'title'])

<div class="card">
    <div class="card-body empty-state">
        <i class="bi {{ $icon }}" aria-hidden="true"></i>
        <p class="fw-semibold mb-0 text-body">{{ $title }}</p>
        @if ($slot->isNotEmpty())
            <p class="mb-0 small">{{ $slot }}</p>
        @endif
    </div>
</div>
