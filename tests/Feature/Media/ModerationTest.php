<?php

namespace Tests\Feature\Media;

use App\Enums\MediaStatus;
use App\Http\Controllers\Media\ModerationController;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private function revision(Media $media): string
    {
        return ModerationController::revision($media);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_admins_see_pending_uploads_with_uploader_details(): void
    {
        $pending = Media::factory()->pending()->create(['title' => 'Awaiting review']);
        Media::factory()->video()->pending()->create(['title' => 'Pending clip']);
        Media::factory()->create(['title' => 'Already approved']);

        $this->actingAs($this->admin())->get(route('moderation.index'))
            ->assertOk()
            ->assertSee('Awaiting review')
            ->assertSee('Pending clip')
            ->assertSee($pending->user->email)
            ->assertDontSee('Already approved');
    }

    public function test_admins_can_approve_uploads_which_then_appear_publicly(): void
    {
        $media = Media::factory()->pending()->create(['title' => 'Ready to publish']);

        $this->get(route('gallery.photos'))->assertDontSee('Ready to publish');

        $this->actingAs($this->admin())->patch(route('moderation.update', $media), ['status' => 'approved', 'revision' => $this->revision($media)])
            ->assertRedirect()->assertSessionHas('status');

        $this->assertSame(MediaStatus::Approved, $media->refresh()->status);
        auth()->logout();
        $this->get(route('gallery.photos'))->assertSee('Ready to publish');
    }

    public function test_rejected_media_does_not_appear_publicly(): void
    {
        $media = Media::factory()->create(['title' => 'Inappropriate']);

        $this->actingAs($this->admin())->patch(route('moderation.update', $media), ['status' => 'rejected', 'revision' => $this->revision($media)]);

        $this->assertSame(MediaStatus::Rejected, $media->refresh()->status);
        auth()->logout();
        $this->get(route('gallery.photos'))->assertDontSee('Inappropriate');
        $this->get(route('media.file', $media))->assertNotFound();
    }

    public function test_ordinary_users_cannot_moderate(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->for($user)->pending()->create();

        $this->actingAs($user)->get(route('moderation.index'))->assertForbidden();
        $this->actingAs($user)->patch(route('moderation.update', $media), ['status' => 'approved', 'revision' => $this->revision($media)])->assertForbidden();

        $this->assertSame(MediaStatus::Pending, $media->refresh()->status);
    }

    public function test_guests_cannot_moderate(): void
    {
        $media = Media::factory()->pending()->create();

        $this->get(route('moderation.index'))->assertRedirect(route('login'));
        $this->patch(route('moderation.update', $media), ['status' => 'approved', 'revision' => $this->revision($media)])->assertRedirect(route('login'));
    }

    public function test_status_must_be_approved_or_rejected(): void
    {
        $media = Media::factory()->create();

        $this->actingAs($this->admin())->patch(route('moderation.update', $media), ['status' => 'pending', 'revision' => $this->revision($media)])
            ->assertSessionHasErrors('status');
    }

    public function test_moderation_link_is_only_shown_to_admins(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee(route('moderation.index'));
        $this->actingAs($this->admin())->get(route('dashboard'))->assertSee(route('moderation.index'));
    }

    public function test_an_emptied_page_redirects_to_the_last_page_with_items(): void
    {
        config(['media.per_page' => 2]);
        Media::factory()->count(2)->pending()->create();

        $this->actingAs($this->admin())->get(route('moderation.index', ['status' => 'pending', 'page' => 2]))
            ->assertRedirect(route('moderation.index', ['status' => 'pending', 'page' => 1]));
    }

    public function test_an_upload_edited_after_the_moderator_opened_it_is_not_approved(): void
    {
        $media = Media::factory()->pending()->create(['title' => 'Harmless']);
        $seen = $this->revision($media);

        $this->travel(1)->seconds();
        $this->actingAs($media->user)->put(route('media.update', $media), ['title' => 'Edited later', 'visibility' => 'public']);

        $this->actingAs($this->admin())->patch(route('moderation.update', $media), ['status' => 'approved', 'revision' => $seen])
            ->assertRedirect()->assertSessionHas('error');

        $this->assertSame(MediaStatus::Pending, $media->refresh()->status);
        $this->actingAs($this->admin())->get(route('moderation.index'))->assertSee($this->revision($media), false);
    }
}
