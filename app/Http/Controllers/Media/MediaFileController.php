<?php

namespace App\Http\Controllers\Media;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaFileController extends Controller
{
    public function show(Request $request, Media $media): Response
    {
        return $this->respond($request, $media, $media->file_path, $media->mime_type);
    }

    public function thumbnail(Request $request, Media $media): Response
    {
        abort_unless($media->thumbnail_path, 404);

        return $this->respond($request, $media, $media->thumbnail_path, 'image/jpeg');
    }

    private function respond(Request $request, Media $media, string $path, string $mimeType): Response
    {
        // 404 rather than 403, so private, pending and rejected media can't be discovered by ID.
        abort_unless(Gate::forUser($request->user())->allows('view', $media), 404);

        $disk = Storage::disk(config('media.disk'));
        abort_unless($disk->exists($path), 404);

        if (config('filesystems.disks.'.config('media.disk').'.driver') === 'local') {
            // A file response supports HTTP range requests, so videos can stream and seek.
            $response = response()->file($disk->path($path), [
                'Content-Type' => $mimeType,
                'Content-Security-Policy' => "default-src 'none'; media-src 'self'; img-src 'self'; sandbox",
            ]);
            // no-cache: caches must recheck with the app each time, so making media private
            // or rejecting it takes effect immediately.
            $response->headers->set('Cache-Control', $media->isPubliclyVisible() ? 'public, no-cache' : 'private, no-store');

            return $response;
        }

        return redirect()->away($disk->temporaryUrl($path, now()->addMinutes(10), [
            'ResponseContentType' => $mimeType,
        ]));
    }
}
