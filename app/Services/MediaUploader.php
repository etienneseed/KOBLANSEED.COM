<?php

namespace App\Services;

use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class MediaUploader
{
    /**
     * Store validated uploads and create their records in one transaction. If anything fails,
     * every file written so far is deleted so no orphaned files are left behind.
     *
     * @param  list<array{0: UploadedFile, 1: array{title: string, description: ?string, visibility: mixed}}>  $items
     * @return list<Media>
     */
    public function storeMany(User $user, MediaType $type, array $items): array
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $type, $items, &$storedPaths) {
                $created = [];

                foreach ($items as [$file, $attributes]) {
                    $created[] = $this->store($user, $type, $file, $attributes, $storedPaths);
                }

                return $created;
            });
        } catch (Throwable $e) {
            Storage::disk(config('media.disk'))->delete($storedPaths);

            throw $e;
        }
    }

    /**
     * @param  array{title: string, description: ?string, visibility: mixed}  $attributes
     * @param  list<string>  $storedPaths
     */
    private function store(User $user, MediaType $type, UploadedFile $file, array $attributes, array &$storedPaths): Media
    {
        $directory = $type->value.'s/'.now()->format('Y/m');

        // hashName(): a random 40-character name with an extension derived from the file's
        // detected MIME type, so the client's filename never touches the storage path.
        $path = $file->store($directory, ['disk' => config('media.disk')]);

        if ($path === false) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        $storedPaths[] = $path;

        $thumbnail = $this->storeThumbnail($file, $type, $directory);

        if ($thumbnail !== null) {
            $storedPaths[] = $thumbnail;
        }

        $media = $user->media()->make($attributes);
        $media->forceFill([
            'media_type' => $type,
            'file_path' => $path,
            'thumbnail_path' => $thumbnail,
            'original_filename' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'status' => MediaStatus::Pending,
        ])->save();

        return $media;
    }

    private function storeThumbnail(UploadedFile $file, MediaType $type, string $directory): ?string
    {
        try {
            $contents = $type === MediaType::Photo
                ? $this->imageThumbnail((string) $file->getRealPath())
                : $this->videoThumbnail((string) $file->getRealPath());
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        if ($contents === null) {
            return null;
        }

        $path = $directory.'/thumbnails/'.Str::random(40).'.jpg';
        Storage::disk(config('media.disk'))->put($path, $contents);

        return $path;
    }

    /**
     * Re-encode a resized JPEG copy; this also drops the original's metadata (e.g. GPS location).
     */
    private function imageThumbnail(string $source): ?string
    {
        $image = @imagecreatefromstring((string) file_get_contents($source));

        if ($image === false) {
            return null;
        }

        $image = $this->applyExifOrientation($image, $source);

        $width = imagesx($image);
        $height = imagesy($image);
        $targetWidth = min((int) config('media.thumbnail_width'), $width);
        $targetHeight = max(1, (int) round($height * $targetWidth / $width));

        $thumbnail = imagecreatetruecolor($targetWidth, $targetHeight);
        imagefill($thumbnail, 0, 0, (int) imagecolorallocate($thumbnail, 255, 255, 255));
        imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        imagejpeg($thumbnail, null, 82);

        return (string) ob_get_clean();
    }

    private function applyExifOrientation(\GdImage $image, string $source): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);

        // Orientations 2, 4, 5 and 7 are mirrored; imagerotate() angles are counter-clockwise.
        if (in_array($orientation, [2, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        } elseif (in_array($orientation, [4, 5], true)) {
            imageflip($image, IMG_FLIP_VERTICAL);
        }

        $angle = [3 => 180, 5 => 270, 6 => 270, 7 => 270, 8 => 90][$orientation] ?? 0;

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    private function videoThumbnail(string $source): ?string
    {
        $ffmpeg = (string) config('media.ffmpeg_path');

        if ($ffmpeg === '' || ! is_executable($ffmpeg)) {
            return null;
        }

        $target = sys_get_temp_dir().'/'.Str::random(40).'.jpg';

        try {
            $process = new Process([
                $ffmpeg, '-v', 'error', '-i', $source, '-frames:v', '1',
                '-vf', 'thumbnail,scale='.(int) config('media.thumbnail_width').':-2', '-y', $target,
            ]);
            $process->setTimeout(60)->run();

            return $process->isSuccessful() && is_file($target) && filesize($target) > 0
                ? (string) file_get_contents($target)
                : null;
        } finally {
            if (is_file($target)) {
                unlink($target);
            }
        }
    }
}
