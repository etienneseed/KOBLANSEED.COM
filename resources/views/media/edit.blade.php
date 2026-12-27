<x-layouts.app title="Edit media" subtitle="Change the title, description or visibility.">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('media.update', $media) }}" novalidate>
                        @csrf
                        @method('PUT')
                        <x-form.input name="title" label="Title" :value="$media->title" maxlength="255" required />
                        <x-media.textarea name="description" :label="config('media.description_required') ? 'Description' : 'Description (optional)'"
                                          :value="$media->description" :required="config('media.description_required')" />
                        <x-media.visibility-select :visibilities="$visibilities" :selected="$media->visibility->value" />
                        <p class="small text-muted">Changing the title or description sends the upload back for review before it appears publicly.</p>
                        <div class="d-flex gap-2">
                            <x-button icon="bi-check2">Save changes</x-button>
                            <a href="{{ route('media.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card media-card">
                <x-media.preview :media="$media" />
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-1 mb-2"><x-media.status-badge :media="$media" /></div>
                    <div class="small text-muted text-break">{{ $media->original_filename }} · {{ \Illuminate\Support\Number::fileSize($media->file_size) }}</div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
