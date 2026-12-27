<x-layouts.public title="Photo gallery" icon="photos" subtitle="Photos shared by our members.">
    @if ($photos->isEmpty())
        <x-empty-state icon="bi-images" title="No photos yet">Approved public photos will appear here.</x-empty-state>
    @else
        <x-media.photo-grid :photos="$photos" />
        <div class="mt-4">{{ $photos->links() }}</div>
    @endif
</x-layouts.public>
