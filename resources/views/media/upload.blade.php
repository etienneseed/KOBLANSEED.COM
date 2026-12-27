<x-layouts.app title="Upload media" subtitle="Share photos and videos. Public uploads are reviewed before they appear in the gallery.">
    @if ($errors->any())
        <x-alert variant="danger" :dismissible="false">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <ul class="nav nav-tabs mb-3" role="tablist">
        @foreach (['photos' => ['Photos', 'bi-images'], 'video' => ['Video', 'bi-camera-video']] as $tab => [$label, $icon])
            <li class="nav-item" role="presentation">
                <a @class(['nav-link', 'active' => $activeTab === $tab]) id="{{ $tab }}-tab" href="{{ route('media.create', ['type' => $tab]) }}"
                   data-bs-toggle="tab" data-bs-target="#{{ $tab }}-pane" role="tab" aria-controls="{{ $tab }}-pane"
                   aria-selected="{{ $activeTab === $tab ? 'true' : 'false' }}">
                    <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
                </a>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        <div @class(['tab-pane fade', 'show active' => $activeTab === 'photos']) id="photos-pane" role="tabpanel" aria-labelledby="photos-tab" tabindex="0">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('media.photos.store') }}" enctype="multipart/form-data" novalidate data-upload-form>
                        @csrf
                        <div class="mb-3">
                            <label for="photos" class="form-label">Photos</label>
                            <input type="file" id="photos" name="photos[]" class="form-control" multiple required
                                   accept="image/jpeg,image/png,image/webp" data-photo-input
                                   data-max-files="{{ $limits['photosPerUpload'] }}" data-max-kb="{{ $limits['photoKb'] }}"
                                   data-description-max="{{ $limits['descriptionMax'] }}" @if ($limits['descriptionRequired']) data-description-required @endif>
                            <div class="form-text">
                                JPG, PNG or WEBP, up to {{ \Illuminate\Support\Number::fileSize($limits['photoKb'] * 1024) }} and
                                {{ $limits['photoDimension'] }}&times;{{ $limits['photoDimension'] }} pixels each.
                                Up to {{ $limits['photosPerUpload'] }} photos at a time.
                            </div>
                        </div>

                        <div class="row g-3 mb-3" data-photo-previews aria-live="polite"></div>

                        <noscript>
                            <x-media.textarea name="description" id="photos-description" :value="null"
                                              :label="$limits['descriptionRequired'] ? 'Description for these photos' : 'Description for these photos (optional)'"
                                              :required="$limits['descriptionRequired']" />
                        </noscript>

                        <x-media.visibility-select :visibilities="$visibilities" id="photo-visibility" />
                        <x-media.upload-feedback />

                        <x-button icon="bi-cloud-arrow-up">Upload photos</x-button>
                    </form>
                </div>
            </div>
        </div>

        <div @class(['tab-pane fade', 'show active' => $activeTab === 'video']) id="video-pane" role="tabpanel" aria-labelledby="video-tab" tabindex="0">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('media.videos.store') }}" enctype="multipart/form-data" novalidate data-upload-form>
                        @csrf
                        <div class="mb-3">
                            <label for="video" class="form-label">Video</label>
                            <input type="file" id="video" name="video" class="form-control" required
                                   accept="video/mp4,video/webm" data-video-input data-max-kb="{{ $limits['videoKb'] }}">
                            <div class="form-text">MP4 or WEBM, up to {{ \Illuminate\Support\Number::fileSize($limits['videoKb'] * 1024) }}.</div>
                            <div class="small text-danger mt-1" data-file-warning></div>
                        </div>

                        <video class="media-video video-preview d-none mb-3" controls muted playsinline data-video-preview aria-label="Selected video preview"></video>

                        <x-form.input name="title" label="Title" maxlength="255" required />
                        <x-media.textarea name="description" :label="$limits['descriptionRequired'] ? 'Description' : 'Description (optional)'"
                                          :required="$limits['descriptionRequired']" />
                        <x-media.visibility-select :visibilities="$visibilities" id="video-visibility" />
                        <x-media.upload-feedback />

                        <x-button icon="bi-cloud-arrow-up">Upload video</x-button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
