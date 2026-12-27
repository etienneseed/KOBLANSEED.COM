<x-layouts.public title="Home">
    <x-slot:hero>
        <section class="public-hero">
            <div class="row align-items-center g-4">
                <div class="col-md-6 text-center">
                    <x-brand.logo variant="hero" :link="false" eager />
                </div>
                <div class="col-md-6">
                    <h1 class="display-6 fw-bold mb-2">Your trusted real estate partner</h1>
                    <p class="lead text-muted mb-4">Browse property photos and videos shared by our members. No account needed.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('gallery.photos') }}" class="btn btn-accent"><i class="bi bi-images me-1" aria-hidden="true"></i>Photo gallery</a>
                        <a href="{{ route('gallery.videos') }}" class="btn btn-outline-primary"><i class="bi bi-camera-video me-1" aria-hidden="true"></i>Video gallery</a>
                    </div>
                </div>
            </div>
        </section>
    </x-slot:hero>

    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="h5 mb-0">Latest photos</h2>
        <a href="{{ route('gallery.photos') }}" class="small">View all</a>
    </div>

    @if ($photos->isEmpty())
        <x-empty-state icon="bi-images" title="No photos yet">Approved public photos will appear here.</x-empty-state>
    @else
        <x-media.photo-grid :photos="$photos" />
    @endif
</x-layouts.public>
