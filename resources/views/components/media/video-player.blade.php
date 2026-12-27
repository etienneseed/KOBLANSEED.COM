@props(['video'])

{{-- preload="none": nothing is downloaded until the visitor presses play. --}}
<video controls preload="none" playsinline class="media-video" @if ($video->thumbnail_path) poster="{{ $video->thumbnailUrl() }}" @endif
       aria-label="{{ $video->title }}">
    <source src="{{ $video->fileUrl() }}" type="{{ $video->mime_type }}">
    Your browser can't play this video.
</video>
