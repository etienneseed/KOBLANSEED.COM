<x-layouts.app title="My media" subtitle="Photos and videos you have uploaded. Only you can see this page.">
    <x-slot:actions>
        <a href="{{ route('media.create') }}" class="btn btn-primary"><i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>Upload media</a>
    </x-slot:actions>

    <ul class="nav nav-pills mb-3" aria-label="Filter by type">
        @foreach (['' => 'All', 'photo' => 'Photos', 'video' => 'Videos'] as $value => $label)
            <li class="nav-item">
                <a @class(['nav-link', 'active' => ($type?->value ?? '') === $value])
                   href="{{ route('media.index', array_filter(['type' => $value])) }}"
                   @if (($type?->value ?? '') === $value) aria-current="page" @endif>{{ $label }}</a>
            </li>
        @endforeach
    </ul>

    @if ($media->isEmpty())
        <x-empty-state icon="bi-collection" title="No uploads yet">
            <a href="{{ route('media.create') }}">Upload your first photo or video.</a>
        </x-empty-state>
    @else
        <div class="row g-4">
            @foreach ($media as $item)
                <div class="col-12 col-sm-6 col-xl-4">
                    <article class="card h-100 media-card">
                        <x-media.preview :media="$item" />
                        <div class="card-body d-flex flex-column">
                            <h2 class="h6 mb-1 text-truncate" title="{{ $item->title }}">{{ $item->title }}</h2>
                            <x-media.description-preview :media="$item" empty="No description" class="mb-2" />
                            <div class="small text-muted mb-2">
                                {{ ucfirst($item->media_type->value) }} · {{ \Illuminate\Support\Number::fileSize($item->file_size) }} ·
                                <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('M j, Y') }}</time>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mb-3"><x-media.status-badge :media="$item" /></div>
                            <div class="mt-auto d-flex gap-2">
                                <a href="{{ route('media.edit', $item) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit
                                </a>
                                <form method="POST" action="{{ route('media.destroy', $item) }}" data-confirm="Delete &quot;{{ $item->title }}&quot;? This can't be undone.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Delete {{ $item->title }}">
                                        <i class="bi bi-trash me-1" aria-hidden="true"></i>Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $media->links() }}</div>
    @endif
</x-layouts.app>
