<x-layouts.app title="Moderation" subtitle="Approve or reject uploads before they appear in the public galleries.">
    <ul class="nav nav-pills mb-3" aria-label="Filter by status">
        @foreach ($statuses as $option)
            <li class="nav-item">
                <a @class(['nav-link', 'active' => $option === $status]) href="{{ route('moderation.index', ['status' => $option->value]) }}"
                   @if ($option === $status) aria-current="page" @endif>{{ $option->label() }}</a>
            </li>
        @endforeach
    </ul>

    @if ($media->isEmpty())
        <x-empty-state icon="bi-shield-check" title="Nothing here">No {{ $status->value }} uploads.</x-empty-state>
    @else
        <div class="row g-4">
            @foreach ($media as $item)
                <div class="col-12 col-md-6 col-xl-4">
                    <article class="card h-100 media-card">
                        <x-media.preview :media="$item" />
                        <div class="card-body d-flex flex-column">
                            <h2 class="h6 mb-1 text-break">{{ $item->title }}</h2>
                            @if ($item->description)
                                <p class="small mb-2 text-break">{{ $item->description }}</p>
                            @endif
                            <dl class="small text-muted mb-3">
                                <dt class="visually-hidden">Uploaded by</dt>
                                <dd class="mb-0"><i class="bi bi-person me-1" aria-hidden="true"></i>{{ $item->user->name }} &lt;{{ $item->user->email }}&gt;</dd>
                                <dt class="visually-hidden">Details</dt>
                                <dd class="mb-0">
                                    {{ ucfirst($item->media_type->value) }} · {{ \Illuminate\Support\Number::fileSize($item->file_size) }} ·
                                    <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->format('M j, Y H:i') }}</time>
                                </dd>
                            </dl>
                            <div class="d-flex flex-wrap gap-1 mb-3"><x-media.status-badge :media="$item" /></div>
                            <div class="mt-auto d-flex gap-2">
                                @if ($item->status !== \App\Enums\MediaStatus::Approved)
                                    <form method="POST" action="{{ route('moderation.update', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="approved">
                                        <input type="hidden" name="revision" value="{{ \App\Http\Controllers\Media\ModerationController::revision($item) }}">
                                        <button type="submit" class="btn btn-success btn-sm" aria-label="Approve {{ $item->title }}">
                                            <i class="bi bi-check-lg me-1" aria-hidden="true"></i>Approve
                                        </button>
                                    </form>
                                @endif
                                @if ($item->status !== \App\Enums\MediaStatus::Rejected)
                                    <form method="POST" action="{{ route('moderation.update', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="rejected">
                                        <input type="hidden" name="revision" value="{{ \App\Http\Controllers\Media\ModerationController::revision($item) }}">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Reject {{ $item->title }}">
                                            <i class="bi bi-x-lg me-1" aria-hidden="true"></i>Reject
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $media->links() }}</div>
    @endif
</x-layouts.app>
