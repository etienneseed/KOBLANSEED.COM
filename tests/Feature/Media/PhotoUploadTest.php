<?php

namespace Tests\Feature\Media;

use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('media.disk'));
    }

    public function test_upload_page_requires_authentication(): void
    {
        $this->get(route('media.create'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('media.create'))->assertOk()->assertSee('Upload photos');
    }

    public function test_authenticated_user_can_upload_photos(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('beach.jpg', 1200, 800), UploadedFile::fake()->image('my_cat-photo.png', 400, 400)],
            'titles' => ['At the beach', ''],
            'descriptions' => ['Sunny day', null],
            'visibility' => 'public',
        ])->assertRedirect(route('media.index'))->assertSessionHas('status');

        $this->assertSame(2, $user->media()->count());

        $beach = $user->media()->firstWhere('title', 'At the beach');
        $this->assertSame(MediaType::Photo, $beach->media_type);
        $this->assertSame(MediaStatus::Pending, $beach->status);
        $this->assertSame('Sunny day', $beach->description);
        $this->assertSame('beach.jpg', $beach->original_filename);
        $this->assertSame('image/jpeg', $beach->mime_type);
        $this->assertGreaterThan(0, $beach->file_size);
        $this->assertStringNotContainsString('beach', $beach->file_path);
        $this->assertMatchesRegularExpression('#^photos/\d{4}/\d{2}/[A-Za-z0-9]{40}\.jpg$#', $beach->file_path);
        Storage::disk(config('media.disk'))->assertExists([$beach->file_path, $beach->thumbnail_path]);

        $this->assertSame(600, getimagesizefromstring(Storage::disk(config('media.disk'))->get($beach->thumbnail_path))[0]);
        $this->assertDatabaseHas('media', ['title' => 'my cat photo']);
    }

    public function test_guests_cannot_upload(): void
    {
        $this->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg')],
            'visibility' => 'public',
        ])->assertRedirect(route('login'));

        $this->assertSame(0, Media::count());
        $this->assertEmpty(Storage::disk(config('media.disk'))->allFiles());
    }

    public function test_non_image_and_active_content_files_are_rejected(): void
    {
        $user = User::factory()->create();

        foreach ([
            UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
            UploadedFile::fake()->create('shell.jpg', 1, 'text/x-php'),
            UploadedFile::fake()->create('drawing.svg', 1, 'image/svg+xml'),
            UploadedFile::fake()->create('page.html', 1, 'text/html'),
            UploadedFile::fake()->create('anim.gif', 1, 'image/gif'),
        ] as $file) {
            $this->actingAs($user)->post(route('media.photos.store'), ['photos' => [$file], 'visibility' => 'public'])
                ->assertSessionHasErrors('photos.0');
        }

        $this->assertSame(0, Media::count());
        $this->assertEmpty(Storage::disk(config('media.disk'))->allFiles());
    }

    public function test_oversized_photos_are_rejected(): void
    {
        config(['media.max_photo_kb' => 100]);

        $this->actingAs(User::factory()->create())->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('big.jpg')->size(101)],
            'visibility' => 'public',
        ])->assertSessionHasErrors('photos.0');

        $this->assertSame(0, Media::count());
    }

    public function test_too_many_photos_at_once_are_rejected(): void
    {
        config(['media.max_photos_per_upload' => 2]);

        $this->actingAs(User::factory()->create())->post(route('media.photos.store'), [
            'photos' => array_map(fn ($i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, 3)),
            'visibility' => 'public',
        ])->assertSessionHasErrors('photos');
    }

    public function test_visibility_must_be_valid(): void
    {
        $this->actingAs(User::factory()->create())->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg')],
            'visibility' => 'everyone',
        ])->assertSessionHasErrors('visibility');
    }

    public function test_status_and_owner_cannot_be_set_by_the_request(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg')],
            'visibility' => 'public',
            'status' => 'approved',
            'user_id' => $other->id,
        ]);

        $media = Media::sole();
        $this->assertSame($user->id, $media->user_id);
        $this->assertSame(MediaStatus::Pending, $media->status);
    }

    public function test_json_uploads_return_the_redirect_url(): void
    {
        $this->actingAs(User::factory()->create())->postJson(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg')],
            'visibility' => 'private',
        ])->assertCreated()->assertJson(['redirect' => route('media.index')]);

        $this->actingAs(User::factory()->create())->postJson(route('media.photos.store'), ['visibility' => 'public'])
            ->assertUnprocessable()->assertJsonValidationErrors('photos');
    }

    public function test_a_failed_upload_leaves_no_files_or_records(): void
    {
        $created = 0;
        Media::creating(function () use (&$created) {
            if (++$created === 2) {
                throw new RuntimeException('Database unavailable');
            }
        });

        $this->withoutExceptionHandling()->expectException(RuntimeException::class);

        try {
            $this->actingAs(User::factory()->create())->post(route('media.photos.store'), [
                'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
                'visibility' => 'public',
            ]);
        } finally {
            $this->assertSame(0, Media::count());
            $this->assertEmpty(Storage::disk(config('media.disk'))->allFiles());
        }
    }

    public function test_uploads_are_rate_limited(): void
    {
        config(['media.uploads_per_minute' => 2]);
        $user = User::factory()->create();

        foreach ([1, 2] as $i) {
            $this->actingAs($user)->post(route('media.photos.store'), ['photos' => [UploadedFile::fake()->image("{$i}.jpg")], 'visibility' => 'public'])
                ->assertRedirect(route('media.index'));
        }

        $this->actingAs($user)->post(route('media.photos.store'), ['photos' => [UploadedFile::fake()->image('3.jpg')], 'visibility' => 'public'])
            ->assertTooManyRequests();
    }

    public function test_thumbnails_follow_exif_orientation_including_mirrored_photos(): void
    {
        $user = User::factory()->create();

        // A 40x20 photo: red left half, blue right half.
        $image = imagecreatetruecolor(40, 20);
        imagefilledrectangle($image, 0, 0, 19, 19, (int) imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 20, 0, 39, 19, (int) imagecolorallocate($image, 0, 0, 255));
        ob_start();
        imagejpeg($image, null, 100);
        $jpeg = (string) ob_get_clean();

        foreach ([2 => [40, 'blue'], 6 => [20, 'red'], 5 => [20, 'red'], 7 => [20, 'blue']] as $orientation => [$width, $topLeft]) {
            $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientation, 0).pack('V', 0);
            $exif = "Exif\0\0".$tiff;
            $file = UploadedFile::fake()->createWithContent("o{$orientation}.jpg", substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

            $this->actingAs($user)->post(route('media.photos.store'), ['photos' => [$file], 'visibility' => 'public'])->assertSessionHasNoErrors();

            $thumbnail = imagecreatefromstring(Storage::disk(config('media.disk'))->get(Media::latest('id')->first()->thumbnail_path));
            $this->assertSame($width, imagesx($thumbnail), "Orientation {$orientation} width");
            $rgb = imagecolorsforindex($thumbnail, imagecolorat($thumbnail, 2, 2));
            $this->assertSame($topLeft, $rgb['red'] > $rgb['blue'] ? 'red' : 'blue', "Orientation {$orientation} top-left colour");
        }
    }
}
