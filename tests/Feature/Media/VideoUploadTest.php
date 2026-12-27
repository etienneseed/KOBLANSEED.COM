<?php

namespace Tests\Feature\Media;

use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('media.disk'));
        config(['media.ffmpeg_path' => null]);
    }

    public function test_authenticated_user_can_upload_a_video(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('media.videos.store'), [
            'video' => UploadedFile::fake()->create('holiday.mp4', 500, 'video/mp4'),
            'title' => 'Holiday',
            'description' => 'Our trip',
            'visibility' => 'private',
        ])->assertRedirect(route('media.index'))->assertSessionHas('status');

        $video = Media::sole();
        $this->assertSame($user->id, $video->user_id);
        $this->assertSame(MediaType::Video, $video->media_type);
        $this->assertSame(MediaStatus::Pending, $video->status);
        $this->assertSame(MediaVisibility::Private, $video->visibility);
        $this->assertSame('video/mp4', $video->mime_type);
        $this->assertSame(500 * 1024, $video->file_size);
        $this->assertNull($video->thumbnail_path);
        $this->assertMatchesRegularExpression('#^videos/\d{4}/\d{2}/[A-Za-z0-9]{40}\.mp4$#', $video->file_path);
        Storage::disk(config('media.disk'))->assertExists($video->file_path);
    }

    public function test_webm_videos_are_accepted(): void
    {
        $this->actingAs(User::factory()->create())->post(route('media.videos.store'), [
            'video' => UploadedFile::fake()->create('clip.webm', 10, 'video/webm'),
            'title' => 'Clip',
            'visibility' => 'public',
        ])->assertSessionHasNoErrors();

        $this->assertSame('video/webm', Media::sole()->mime_type);
    }

    public function test_guests_cannot_upload_videos(): void
    {
        $this->post(route('media.videos.store'), [
            'video' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4'),
            'title' => 'A',
            'visibility' => 'public',
        ])->assertRedirect(route('login'));

        $this->assertSame(0, Media::count());
    }

    public function test_invalid_videos_are_rejected(): void
    {
        $user = User::factory()->create();

        foreach ([
            UploadedFile::fake()->create('clip.avi', 10, 'video/x-msvideo'),
            UploadedFile::fake()->create('clip.mp4', 10, 'application/x-php'),
            UploadedFile::fake()->image('photo.jpg'),
        ] as $file) {
            $this->actingAs($user)->post(route('media.videos.store'), ['video' => $file, 'title' => 'X', 'visibility' => 'public'])
                ->assertSessionHasErrors('video');
        }

        $this->assertSame(0, Media::count());
        $this->assertEmpty(Storage::disk(config('media.disk'))->allFiles());
    }

    public function test_oversized_videos_are_rejected(): void
    {
        config(['media.max_video_kb' => 1000]);

        $this->actingAs(User::factory()->create())->post(route('media.videos.store'), [
            'video' => UploadedFile::fake()->create('big.mp4', 1001, 'video/mp4'),
            'title' => 'Big',
            'visibility' => 'public',
        ])->assertSessionHasErrors('video');

        $this->assertSame(0, Media::count());
    }

    public function test_title_is_required(): void
    {
        $this->actingAs(User::factory()->create())->post(route('media.videos.store'), [
            'video' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4'),
            'visibility' => 'public',
        ])->assertSessionHasErrors('title');
    }

    public function test_video_form_is_reachable_without_javascript(): void
    {
        $this->actingAs(User::factory()->create())->get(route('media.create', ['type' => 'video']))
            ->assertOk()
            ->assertSee('class="tab-pane fade show active" id="video-pane"', false)
            ->assertSee('href="'.route('media.create', ['type' => 'video']).'"', false);
    }
}
