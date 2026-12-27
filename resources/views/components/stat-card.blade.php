@props(['label', 'value', 'icon', 'note' => null, 'placeholder' => false])

<div {{ $attributes->class(['card stat-card h-100']) }}>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <span class="stat-icon"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
            @if ($placeholder)
                <span class="badge bg-warning-subtle text-warning-emphasis stat-badge">Placeholder</span>
            @endif
        </div>
        <div class="stat-value">{{ $value }}</div>
        <div class="stat-label">{{ $label }}</div>
        @if ($note)
            <div class="stat-note">{{ $note }}</div>
        @endif
    </div>
</div>
