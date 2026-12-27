<?php

namespace Database\Factories;

use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->optional()->sentence(),
            'media_type' => MediaType::Photo,
            'file_path' => 'photos/'.Str::random(40).'.jpg',
            'thumbnail_path' => null,
            'original_filename' => 'photo.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 1024,
            'visibility' => MediaVisibility::Public,
            'status' => MediaStatus::Approved,
        ];
    }

    public function video(): static
    {
        return $this->state(fn () => [
            'media_type' => MediaType::Video,
            'file_path' => 'videos/'.Str::random(40).'.mp4',
            'original_filename' => 'clip.mp4',
            'mime_type' => 'video/mp4',
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => MediaStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => ['status' => MediaStatus::Rejected]);
    }

    public function private(): static
    {
        return $this->state(fn () => ['visibility' => MediaVisibility::Private]);
    }
}
