<?php

namespace App\Http\Controllers\Media;

use App\Enums\MediaType;
use App\Enums\MediaVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Media\StorePhotosRequest;
use App\Http\Requests\Media\StoreVideoRequest;
use App\Services\MediaUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MediaUploadController extends Controller
{
    public function create(Request $request): View
    {
        return view('media.upload', [
            // The tabs are also links (?type=video), so the video form is reachable without JavaScript.
            'activeTab' => $request->query('type') === 'video' || $request->old('title') !== null ? 'video' : 'photos',
            'limits' => [
                'photoKb' => (int) config('media.max_photo_kb'),
                'videoKb' => (int) config('media.max_video_kb'),
                'photosPerUpload' => (int) config('media.max_photos_per_upload'),
                'photoDimension' => (int) config('media.max_photo_dimension'),
                'descriptionMax' => (int) config('media.description_max_length'),
                'descriptionRequired' => (bool) config('media.description_required'),
            ],
            'visibilities' => MediaVisibility::cases(),
        ]);
    }

    public function storePhotos(StorePhotosRequest $request, MediaUploader $uploader): RedirectResponse|JsonResponse
    {
        $visibility = $request->enum('visibility', MediaVisibility::class);

        $items = collect($request->file('photos'))->values()->map(fn (UploadedFile $file, int $i) => [$file, [
            'title' => trim((string) $request->input("titles.{$i}")) ?: $this->titleFromFilename($file),
            'description' => $request->input("descriptions.{$i}") ?: $request->input('description'),
            'visibility' => $visibility,
        ]])->all();

        $created = $uploader->storeMany($request->user(), MediaType::Photo, $items);

        return $this->uploaded($request, trans_choice('{1} 1 photo uploaded.|[2,*] :count photos uploaded.', count($created)));
    }

    public function storeVideo(StoreVideoRequest $request, MediaUploader $uploader): RedirectResponse|JsonResponse
    {
        $uploader->storeMany($request->user(), MediaType::Video, [[$request->file('video'), [
            'title' => $request->string('title')->trim()->toString(),
            'description' => $request->input('description'),
            'visibility' => $request->enum('visibility', MediaVisibility::class),
        ]]]);

        return $this->uploaded($request, 'Video uploaded.');
    }

    private function uploaded(Request $request, string $message): RedirectResponse|JsonResponse
    {
        $message .= ' Public uploads appear in the gallery after an administrator approves them.';

        if ($request->expectsJson()) {
            $request->session()->flash('status', $message);

            return response()->json(['redirect' => route('media.index')], 201);
        }

        return redirect()->route('media.index')->with('status', $message);
    }

    private function titleFromFilename(UploadedFile $file): string
    {
        $name = Str::of(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
            ->replace(['_', '-'], ' ')
            ->squish()
            ->limit(255, '')
            ->toString();

        return $name !== '' ? $name : 'Untitled photo';
    }
}
