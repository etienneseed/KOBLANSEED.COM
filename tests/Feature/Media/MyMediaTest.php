<?php

namespace Tests\Feature\Media;

use App\Enums\MediaStatus;
use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MyMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_media_requires_authentication(): void
    {
        $this->get(route('media.index'))->assertRedirect(route('login'));
    }

    public function test_users_see_only_their_own_media_including_status(): void
    {
        $user = User::factory()->create();
        Media::factory()->for($user)->pending()->private()->create(['title' => 'My pending photo']);
        Media::factory()->for($user)->video()->rejected()->create(['title' => 'My rejected video']);
        Media::factory()->create(['title' => 'Someone else']);

        $this->actingAs($user)->get(route('media.index'))
            ->assertOk()
            ->assertSee('My pending photo')
            ->assertSee('My rejected video')
            ->assertSee('Pending')
            ->assertSee('Rejected')
            ->assertDontSee('Someone else');

        $this->actingAs($user)->get(route('media.index', ['type' => 'video']))
            ->assertSee('My rejected video')
            ->assertDontSee('My pending photo');
    }

    public function test_users_can_edit_their_own_media(): void
    {
        $media = Media::factory()->create();

        $this->actingAs($media->user)->get(route('media.edit', $media))->assertOk()->assertSee($media->title);

        $this->actingAs($media->user)->put(route('media.update', $media), [
            'title' => 'New title',
            'description' => 'New description',
            'visibility' => 'private',
        ])->assertRedirect(route('media.index'));

        $media->refresh();
        $this->assertSame('New title', $media->title);
        $this->assertSame(MediaVisibility::Private, $media->visibility);
        $this->assertSame(MediaStatus::Pending, $media->status, 'Edited text must be reviewed again.');
    }

    public function test_changing_only_visibility_keeps_the_approval(): void
    {
        $media = Media::factory()->private()->create();

        $this->actingAs($media->user)->put(route('media.update', $media), [
            'title' => $media->title,
            'description' => $media->description,
            'visibility' => 'public',
        ]);

        $this->assertSame(MediaStatus::Approved, $media->refresh()->status);
        $this->assertTrue($media->isPubliclyVisible());
    }

    public function test_users_cannot_edit_or_change_visibility_of_other_users_media(): void
    {
        $media = Media::factory()->create(['title' => 'Original']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('media.edit', $media))->assertForbidden();
        $this->actingAs($intruder)->put(route('media.update', $media), [
            'title' => 'Hacked',
            'visibility' => 'private',
        ])->assertForbidden();

        $media->refresh();
        $this->assertSame('Original', $media->title);
        $this->assertSame(MediaVisibility::Public, $media->visibility);
    }

    public function test_users_can_delete_their_own_media_and_its_files(): void
    {
        Storage::fake(config('media.disk'));
        $media = Media::factory()->create(['thumbnail_path' => 'photos/thumbnails/t.jpg']);
        Storage::disk(config('media.disk'))->put($media->file_path, 'x');
        Storage::disk(config('media.disk'))->put($media->thumbnail_path, 'x');

        $this->actingAs($media->user)->delete(route('media.destroy', $media))->assertRedirect(route('media.index'));

        $this->assertModelMissing($media);
        Storage::disk(config('media.disk'))->assertMissing([$media->file_path, $media->thumbnail_path]);
    }

    public function test_users_cannot_delete_other_users_media(): void
    {
        Storage::fake(config('media.disk'));
        $media = Media::factory()->create();
        Storage::disk(config('media.disk'))->put($media->file_path, 'x');

        $this->actingAs(User::factory()->create())->delete(route('media.destroy', $media))->assertForbidden();

        $this->assertModelExists($media);
        Storage::disk(config('media.disk'))->assertExists($media->file_path);
    }

    public function test_guests_cannot_edit_or_delete_media(): void
    {
        $media = Media::factory()->create();

        $this->put(route('media.update', $media), ['title' => 'x', 'visibility' => 'public'])->assertRedirect(route('login'));
        $this->delete(route('media.destroy', $media))->assertRedirect(route('login'));
        $this->assertModelExists($media);
    }
}
