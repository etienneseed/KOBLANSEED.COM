@props(['media'])

<span class="badge {{ $media->status->badgeClass() }}">{{ $media->status->label() }}</span>
<span class="badge text-bg-light border">
    <i class="bi {{ $media->visibility === \App\Enums\MediaVisibility::Public ? 'bi-globe2' : 'bi-lock' }} me-1" aria-hidden="true"></i>{{ $media->visibility->label() }}
</span>
