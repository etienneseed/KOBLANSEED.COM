@props(['photos'])

<div class="media-grid">
    @foreach ($photos as $photo)
        <figure class="media-card card">
            <button type="button" class="media-thumb" data-lightbox-src="{{ $photo->fileUrl() }}"
                    data-lightbox-title="{{ $photo->title }}" aria-label="View larger: {{ $photo->title }}">
                <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->title }}" loading="lazy" decoding="async">
            </button>
            <figcaption class="card-body">
                <div class="fw-semibold text-truncate" title="{{ $photo->title }}">{{ $photo->title }}</div>
                <div class="small text-muted text-truncate">
                    {{ $photo->user->name }} · <time datetime="{{ $photo->created_at->toIso8601String() }}">{{ $photo->created_at->format('M j, Y') }}</time>
                </div>
            </figcaption>
        </figure>
    @endforeach
</div>
