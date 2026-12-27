<?php

namespace App\Models;

use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Enums\MediaVisibility;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'description', 'visibility'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    protected static function booted(): void
    {
        static::deleted(function (Media $media) {
            Storage::disk(config('media.disk'))->delete(array_filter([$media->file_path, $media->thumbnail_path]));
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'media_type' => MediaType::class,
            'visibility' => MediaVisibility::class,
            'status' => MediaStatus::class,
            'file_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Media anyone may see: public and approved.
     *
     * @param  Builder<Media>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('visibility', MediaVisibility::Public)->where('status', MediaStatus::Approved);
    }

    /**
     * @param  Builder<Media>  $query
     */
    public function scopeOfType(Builder $query, MediaType $type): void
    {
        $query->where('media_type', $type);
    }

    public function isPubliclyVisible(): bool
    {
        return $this->visibility === MediaVisibility::Public && $this->status === MediaStatus::Approved;
    }

    public function isPhoto(): bool
    {
        return $this->media_type === MediaType::Photo;
    }

    public function fileUrl(): string
    {
        return route('media.file', $this);
    }

    public function thumbnailUrl(): ?string
    {
        if ($this->thumbnail_path) {
            return route('media.thumbnail', $this);
        }

        return $this->isPhoto() ? $this->fileUrl() : null;
    }
}
