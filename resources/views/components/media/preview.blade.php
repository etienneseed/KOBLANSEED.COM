@props(['media'])

@if ($media->isPhoto())
    <button type="button" class="media-thumb" data-lightbox-src="{{ $media->fileUrl() }}"
            data-lightbox-title="{{ $media->title }}" aria-label="View larger: {{ $media->title }}">
        <img src="{{ $media->thumbnailUrl() }}" alt="{{ $media->title }}" loading="lazy" decoding="async">
    </button>
@else
    <x-media.video-player :video="$media" />
@endif
