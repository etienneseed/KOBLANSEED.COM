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
