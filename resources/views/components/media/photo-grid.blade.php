@props(['photos'])

<div class="media-grid">
    @foreach ($photos as $photo)
        <figure class="media-card card">
            <a href="{{ route('gallery.photos.show', $photo) }}" class="media-thumb" aria-label="View {{ $photo->title }}">
                <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->title }}" loading="lazy" decoding="async">
            </a>
            <figcaption class="card-body">
                <a href="{{ route('gallery.photos.show', $photo) }}" class="d-block fw-semibold text-body text-truncate" title="{{ $photo->title }}">{{ $photo->title }}</a>
                <x-media.description-preview :media="$photo" />
                <div class="small text-muted text-truncate">
                    {{ $photo->user->name }} · <time datetime="{{ $photo->created_at->toIso8601String() }}">{{ $photo->created_at->format('M j, Y') }}</time>
                </div>
            </figcaption>
        </figure>
    @endforeach
</div>
