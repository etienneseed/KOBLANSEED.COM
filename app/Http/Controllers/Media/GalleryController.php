<?php

namespace App\Http\Controllers\Media;

use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function photos(): View
    {
        return view('gallery.photos', ['photos' => $this->publicMedia(MediaType::Photo)]);
    }

    public function videos(): View
    {
        return view('gallery.videos', ['videos' => $this->publicMedia(MediaType::Video)]);
    }

    public function showPhoto(Media $media): View
    {
        return $this->show($media, MediaType::Photo);
    }

    public function showVideo(Media $media): View
    {
        return $this->show($media, MediaType::Video);
    }

    private function show(Media $media, MediaType $type): View
    {
        // Only approved public media of the matching type; anything else is indistinguishable from a missing page.
        abort_unless($media->isPubliclyVisible() && $media->media_type === $type, 404);

        return view('gallery.show', ['media' => $media->load('user:id,name')]);
    }

    /**
     * @return LengthAwarePaginator<int, Media>
     */
    private function publicMedia(MediaType $type): LengthAwarePaginator
    {
        return Media::publiclyVisible()
            ->ofType($type)
            ->with('user:id,name')
            ->latest()
            ->paginate((int) config('media.per_page'));
    }
}
