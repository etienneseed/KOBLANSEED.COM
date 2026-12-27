<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaFileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('media.disk'));
    }

    private function mediaWithFile(Media|array $attributes = []): Media
    {
        $media = $attributes instanceof Media ? $attributes : Media::factory()->create($attributes);
        Storage::disk(config('media.disk'))->put($media->file_path, UploadedFile::fake()->image('a.jpg')->getContent());

        return $media;
    }

    public function test_public_approved_media_is_served_to_guests(): void
    {
        $media = $this->mediaWithFile();

        $this->get(route('media.file', $media))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_private_pending_and_rejected_media_are_hidden_from_guests_and_other_users(): void
    {
        $other = User::factory()->create();

        foreach (['private', 'pending', 'rejected'] as $state) {
            $media = $this->mediaWithFile(Media::factory()->{$state}()->create());

            $this->get(route('media.file', $media))->assertNotFound();
            $this->actingAs($other)->get(route('media.file', $media))->assertNotFound();
            auth()->logout();
        }
    }

    public function test_owners_and_admins_can_view_private_media(): void
    {
        $media = $this->mediaWithFile(Media::factory()->private()->pending()->create());
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($media->user)->get(route('media.file', $media))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($admin)->get(route('media.file', $media))->assertOk();
    }

    public function test_video_files_support_range_requests(): void
    {
        $media = Media::factory()->video()->create();
        Storage::disk(config('media.disk'))->put($media->file_path, str_repeat('0123456789', 100));

        $this->get(route('media.file', $media), ['Range' => 'bytes=0-9'])
            ->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 0-9/1000');
    }

    public function test_missing_thumbnails_return_not_found(): void
    {
        $this->get(route('media.thumbnail', Media::factory()->create()))->assertNotFound();
    }

    public function test_public_files_must_be_revalidated_so_revoking_access_takes_effect(): void
    {
        $media = $this->mediaWithFile();

        $this->get(route('media.file', $media))->assertOk()->assertHeader('Cache-Control', 'no-cache, public');

        $media->forceFill(['visibility' => 'private'])->save();

        $this->get(route('media.file', $media))->assertNotFound();
    }
}
