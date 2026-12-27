<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_photo_gallery_shows_only_public_approved_photos_to_guests(): void
    {
        Media::factory()->create(['title' => 'Visible photo']);
        Media::factory()->pending()->create(['title' => 'Pending photo']);
        Media::factory()->rejected()->create(['title' => 'Rejected photo']);
        Media::factory()->private()->create(['title' => 'Private photo']);
        Media::factory()->video()->create(['title' => 'Some video']);

        $this->get(route('gallery.photos'))
            ->assertOk()
            ->assertSee('Visible photo')
            ->assertSee('loading="lazy"', false)
            ->assertDontSee('Pending photo')
            ->assertDontSee('Rejected photo')
            ->assertDontSee('Private photo')
            ->assertDontSee('Some video');
    }

    public function test_video_gallery_shows_only_public_approved_videos(): void
    {
        $visible = Media::factory()->video()->create(['title' => 'Visible video']);
        Media::factory()->video()->pending()->create(['title' => 'Pending video']);
        Media::factory()->video()->rejected()->create(['title' => 'Rejected video']);
        Media::factory()->video()->private()->create(['title' => 'Private video']);
        Media::factory()->create(['title' => 'Some photo']);

        $this->get(route('gallery.videos'))
            ->assertOk()
            ->assertSee('Visible video')
            ->assertSee('preload="none"', false)
            ->assertSee(route('media.file', $visible), false)
            ->assertDontSee('Pending video')
            ->assertDontSee('Rejected video')
            ->assertDontSee('Private video')
            ->assertDontSee('Some photo');
    }

    public function test_galleries_show_uploader_names_and_dates(): void
    {
        $photo = Media::factory()->create();

        $this->get(route('gallery.photos'))
            ->assertSee($photo->user->name)
            ->assertSee($photo->created_at->format('M j, Y'))
            ->assertDontSee($photo->user->email);
    }

    public function test_galleries_are_paginated(): void
    {
        config(['media.per_page' => 12]);
        Media::factory()->count(12)->create(['created_at' => now()->subDay()]);
        Media::factory()->create(['title' => 'Oldest photo', 'created_at' => now()->subWeek()]);

        $this->get(route('gallery.photos'))->assertOk()->assertDontSee('Oldest photo')->assertSee('page=2', false);
        $this->get(route('gallery.photos', ['page' => 2]))->assertOk()->assertSee('Oldest photo');
    }

    public function test_galleries_show_empty_states(): void
    {
        $this->get(route('gallery.photos'))->assertOk()->assertSee('No photos yet');
        $this->get(route('gallery.videos'))->assertOk()->assertSee('No videos yet');
    }

    public function test_home_page_shows_latest_public_photos(): void
    {
        Media::factory()->create(['title' => 'Homepage photo']);
        Media::factory()->private()->create(['title' => 'Hidden photo']);

        $this->get(route('home'))->assertOk()->assertSee('Homepage photo')->assertDontSee('Hidden photo');
    }
}
