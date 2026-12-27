<x-layouts.public title="Video gallery" icon="videos" subtitle="Videos shared by our members.">
    @if ($videos->isEmpty())
        <x-empty-state icon="bi-camera-video" title="No videos yet">Approved public videos will appear here.</x-empty-state>
    @else
        <div class="row g-4">
            @foreach ($videos as $video)
                <div class="col-12 col-md-6 col-xl-4">
                    <article class="card h-100">
                        <x-media.video-player :video="$video" />
                        <div class="card-body">
                            <h2 class="h6 mb-1 text-truncate" title="{{ $video->title }}">
                                <a href="{{ route('gallery.videos.show', $video) }}" class="text-body">{{ $video->title }}</a>
                            </h2>
                            <x-media.description-preview :media="$video" />
                            <div class="small text-muted">
                                {{ $video->user->name }} · <time datetime="{{ $video->created_at->toIso8601String() }}">{{ $video->created_at->format('M j, Y') }}</time>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $videos->links() }}</div>
    @endif
</x-layouts.public>
