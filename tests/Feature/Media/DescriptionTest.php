<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DescriptionTest extends TestCase
{
    use RefreshDatabase;

    private const LONG = 'The sun was setting over the bay while the fishing boats came home. Gulls followed them in, and the whole harbour glowed a deep orange until the lights came on. END-OF-TEXT';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('media.disk'));
        config(['media.ffmpeg_path' => null]);
    }

    public function test_photo_descriptions_are_saved_per_photo(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            'titles' => ['First', 'Second'],
            'descriptions' => ["Line one\nLine two", ''],
            'visibility' => 'public',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('media', ['title' => 'First', 'description' => "Line one\nLine two"]);
        $this->assertNull(Media::firstWhere('title', 'Second')->description, 'Empty descriptions are stored as NULL.');
    }

    public function test_video_descriptions_are_saved(): void
    {
        $this->actingAs(User::factory()->create())->post(route('media.videos.store'), [
            'video' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4'),
            'title' => 'Clip',
            'description' => self::LONG,
            'visibility' => 'public',
        ])->assertSessionHasNoErrors();

        $this->assertSame(self::LONG, Media::sole()->description);
    }

    public function test_upload_forms_show_the_description_textarea_and_placeholder(): void
    {
        $this->actingAs(User::factory()->create())->get(route('media.create'))
            ->assertOk()
            ->assertSee('<textarea id="description" name="description"', false)
            ->assertSee('placeholder="Write a description about this photo or video..."', false)
            ->assertSee('data-description-max="2000"', false);
    }

    public function test_title_and_description_lengths_are_validated(): void
    {
        config(['media.description_max_length' => 50]);
        $user = User::factory()->create();
        $valid = fn (array $overrides) => array_merge([
            'video' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4'),
            'title' => 'Clip',
            'visibility' => 'public',
        ], $overrides);

        $this->actingAs($user)->post(route('media.videos.store'), $valid(['title' => str_repeat('a', 256)]))->assertSessionHasErrors('title');
        $this->actingAs($user)->post(route('media.videos.store'), $valid(['description' => str_repeat('a', 51)]))->assertSessionHasErrors('description');
        $this->actingAs($user)->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg')], 'descriptions' => [str_repeat('a', 51)], 'visibility' => 'public',
        ])->assertSessionHasErrors('descriptions.0');

        $this->actingAs($user)->post(route('media.videos.store'), $valid(['title' => str_repeat('a', 255), 'description' => str_repeat('a', 50)]))
            ->assertSessionHasNoErrors();
        $this->assertSame(255, strlen(Media::sole()->title));
    }

    public function test_descriptions_can_be_made_required(): void
    {
        config(['media.description_required' => true]);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('media.videos.store'), [
            'video' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4'), 'title' => 'Clip', 'visibility' => 'public',
        ])->assertSessionHasErrors('description');

        $this->actingAs($user)->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            'descriptions' => ['Only one'],
            'visibility' => 'public',
        ])->assertSessionHasErrors('descriptions');

        $this->assertSame(0, Media::count());
    }

    public function test_gallery_cards_show_a_short_description_preview(): void
    {
        $photo = Media::factory()->create(['description' => self::LONG]);
        $video = Media::factory()->video()->create(['description' => self::LONG]);

        $this->get(route('gallery.photos'))->assertOk()
            ->assertSee(Str::limit(self::LONG, 140))
            ->assertDontSee('END-OF-TEXT')
            ->assertSee(route('gallery.photos.show', $photo), false);

        $this->get(route('gallery.videos'))->assertOk()
            ->assertSee(Str::limit(self::LONG, 140))
            ->assertDontSee('END-OF-TEXT')
            ->assertSee(route('gallery.videos.show', $video), false);
    }

    public function test_detail_pages_show_the_full_description_and_details(): void
    {
        $photo = Media::factory()->create(['title' => 'Harbour', 'description' => self::LONG]);
        $video = Media::factory()->video()->create(['title' => 'Boats', 'description' => self::LONG]);

        $this->get(route('gallery.photos.show', $photo))->assertOk()
            ->assertSee('Harbour')
            ->assertSee(self::LONG)
            ->assertSee($photo->user->name)
            ->assertSee($photo->created_at->format('M j, Y'))
            ->assertSee(route('media.file', $photo), false);

        $this->get(route('gallery.videos.show', $video))->assertOk()
            ->assertSee('Boats')
            ->assertSee(self::LONG)
            ->assertSee('<video controls', false)
            ->assertSee(route('media.file', $video), false);
    }

    public function test_descriptions_are_escaped(): void
    {
        $photo = Media::factory()->create(['description' => '<script>alert(1)</script>']);

        $this->get(route('gallery.photos.show', $photo))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_empty_descriptions_are_handled(): void
    {
        $photo = Media::factory()->create(['description' => null]);

        $this->get(route('gallery.photos'))->assertOk();
        $this->get(route('gallery.photos.show', $photo))->assertOk()->assertSee('No description.');
        $this->actingAs($photo->user)->get(route('media.index'))->assertOk()->assertSee('No description');
    }

    public function test_private_and_unapproved_media_is_not_exposed_publicly(): void
    {
        $hidden = [
            Media::factory()->private()->create(['description' => 'SECRET-PRIVATE']),
            Media::factory()->pending()->create(['description' => 'SECRET-PENDING']),
            Media::factory()->rejected()->create(['description' => 'SECRET-REJECTED']),
            Media::factory()->video()->private()->create(['description' => 'SECRET-VIDEO']),
        ];

        foreach ([route('home'), route('gallery.photos'), route('gallery.videos')] as $url) {
            $this->get($url)->assertOk()->assertDontSee('SECRET-');
        }

        foreach ($hidden as $media) {
            $this->get(route('gallery.photos.show', $media))->assertNotFound();
            $this->get(route('gallery.videos.show', $media))->assertNotFound();
        }

        $this->actingAs(User::factory()->create())->get(route('gallery.photos.show', $hidden[0]))->assertNotFound();
    }

    public function test_detail_routes_only_show_the_matching_media_type(): void
    {
        $photo = Media::factory()->create();
        $video = Media::factory()->video()->create();

        $this->get(route('gallery.videos.show', $photo))->assertNotFound();
        $this->get(route('gallery.photos.show', $video))->assertNotFound();
    }

    public function test_my_media_shows_descriptions_and_owners_can_edit_them(): void
    {
        $media = Media::factory()->create(['description' => 'Old words']);

        $this->actingAs($media->user)->get(route('media.index'))->assertSee('Old words');
        $this->actingAs($media->user)->get(route('media.edit', $media))
            ->assertSee('Old words')
            ->assertSee('placeholder="Write a description about this photo or video..."', false);

        $this->actingAs($media->user)->put(route('media.update', $media), [
            'title' => $media->title,
            'description' => 'New words',
            'visibility' => 'public',
        ])->assertRedirect(route('media.index'));

        $this->assertSame('New words', $media->refresh()->description);

        // Back in the public gallery once an administrator re-approves it.
        $this->get(route('gallery.photos.show', $media))->assertNotFound();
        $media->forceFill(['status' => 'approved'])->save();
        $this->get(route('gallery.photos.show', $media))->assertOk()->assertSee('New words');
    }

    public function test_users_cannot_edit_another_users_description(): void
    {
        $media = Media::factory()->create(['description' => 'Original']);

        $this->actingAs(User::factory()->create())->put(route('media.update', $media), [
            'title' => $media->title,
            'description' => 'Defaced',
            'visibility' => 'public',
        ])->assertForbidden();

        $this->assertSame('Original', $media->refresh()->description);
    }

    public function test_photos_uploaded_without_javascript_can_share_one_description(): void
    {
        config(['media.description_required' => true]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('media.create'))->assertSee('<noscript>', false)->assertSee('id="photos-description"', false);

        $this->actingAs($user)->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            'visibility' => 'public',
        ])->assertSessionHasErrors(['description', 'descriptions']);

        $this->actingAs($user)->post(route('media.photos.store'), [
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            'description' => 'Shared words',
            'visibility' => 'public',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Shared words', 'Shared words'], Media::pluck('description')->all());
    }
}
