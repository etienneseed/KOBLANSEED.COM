<x-layouts.public :title="$media->title" :icon="$media->isPhoto() ? 'photos' : 'videos'">
    <x-slot:hero>
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item">
                    <a href="{{ route($media->isPhoto() ? 'gallery.photos' : 'gallery.videos') }}">{{ $media->isPhoto() ? 'Photo gallery' : 'Video gallery' }}</a>
                </li>
                <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $media->title }}</li>
            </ol>
        </nav>
    </x-slot:hero>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card media-card">
                @if ($media->isPhoto())
                    <img src="{{ $media->fileUrl() }}" alt="{{ $media->title }}" class="media-detail-image">
                @else
                    <video controls preload="metadata" playsinline class="media-video" @if ($media->thumbnail_path) poster="{{ $media->thumbnailUrl() }}" @endif
                           aria-label="{{ $media->title }}">
                        <source src="{{ $media->fileUrl() }}" type="{{ $media->mime_type }}">
                        Your browser can't play this video.
                    </video>
                @endif
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body">
                    <h1 class="h4 text-break">{{ $media->title }}</h1>
                    <p class="small text-muted">
                        <i class="bi bi-person me-1" aria-hidden="true"></i>{{ $media->user->name }} ·
                        <time datetime="{{ $media->created_at->toIso8601String() }}">{{ $media->created_at->format('M j, Y') }}</time>
                    </p>
                    @if ($media->description)
                        <div class="media-description">{{ $media->description }}</div>
                    @else
                        <p class="text-muted fst-italic mb-0">No description.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.public>
