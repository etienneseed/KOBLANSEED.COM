<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    private const ALT = 'alt="Koblanseed.com – Real Estate and Property Platform"';

    public function test_logo_files_exist_and_keep_the_original_proportions(): void
    {
        $original = public_path('images/branding/koblanseed-logo.png');
        $this->assertFileExists($original);
        $this->assertSame([1536, 1024], array_slice(getimagesize($original), 0, 2));

        foreach ([240, 480, 960] as $width) {
            [$w, $h] = getimagesize(public_path("images/branding/koblanseed-logo-{$width}.webp"));
            $this->assertSame([$width, (int) round($width * 1024 / 1536)], [$w, $h]);
        }

        foreach (['koblanseed-logo-480.png', 'favicon-32.png', 'icon-192.png', 'apple-touch-icon.png'] as $file) {
            $this->assertFileExists(public_path("images/branding/{$file}"));
        }
        $this->assertFileExists(public_path('favicon.ico'));
    }

    public function test_guest_pages_show_the_logo_linked_to_the_home_page(): void
    {
        foreach ([route('home'), route('gallery.photos'), route('gallery.videos'), route('login'), route('password.request'), route('password.reset', 'token')] as $url) {
            $response = $this->get($url)->assertOk()->assertSee(self::ALT, false);

            $this->assertAssetsExist($response->getContent(), $url);
            $response->assertSee('href="'.route('home').'"', false);
        }
    }

    public function test_dashboard_and_admin_pages_show_the_logo_in_sidebar_topbar_and_footer(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        foreach ([route('dashboard'), route('media.index'), route('media.create'), route('password.edit'), route('moderation.index')] as $url) {
            $content = $this->actingAs($admin)->get($url)->assertOk()->getContent();

            $this->assertGreaterThanOrEqual(3, substr_count($content, self::ALT), "Sidebar, top bar and footer logos on {$url}");
            $this->assertStringContainsString('brand-logo-sidebar', $content);
            $this->assertStringContainsString('brand-logo-topbar', $content);
            $this->assertStringContainsString('brand-logo-footer', $content);
            $this->assertAssetsExist($content, $url);
        }
    }

    public function test_general_pages_use_the_logo_favicon(): void
    {
        $user = User::factory()->create();

        foreach ([route('home'), route('login'), route('password.request')] as $url) {
            $this->assertLogoFavicon($this->get($url)->assertOk());
        }

        $this->assertLogoFavicon($this->actingAs($user)->get(route('media.index'))->assertOk());
    }

    public function test_photo_and_video_pages_have_their_own_favicons(): void
    {
        $photo = Media::factory()->create();
        $video = Media::factory()->video()->create();

        foreach ([
            'photos' => [route('gallery.photos'), route('gallery.photos.show', $photo)],
            'videos' => [route('gallery.videos'), route('gallery.videos.show', $video)],
        ] as $section => $urls) {
            foreach ($urls as $url) {
                $this->get($url)->assertOk()
                    ->assertSee('<link rel="icon" type="image/png" sizes="32x32" href="'.asset("images/branding/favicon-{$section}-32.png").'">', false)
                    ->assertSee(asset("images/branding/favicon-{$section}-192.png"), false)
                    ->assertDontSee(asset('favicon.ico'), false)
                    ->assertSee('<link rel="apple-touch-icon"', false);
            }

            foreach ([32, 192] as $size) {
                $this->assertSame([$size, $size], array_slice(getimagesize(public_path("images/branding/favicon-{$section}-{$size}.png")), 0, 2));
            }
        }
    }

    private function assertLogoFavicon(TestResponse $response): void
    {
        $response->assertSee('<link rel="icon" href="'.asset('favicon.ico').'"', false)
            ->assertSee(asset('images/branding/favicon-32.png'), false)
            ->assertSee('<link rel="apple-touch-icon" href="'.asset('images/branding/apple-touch-icon.png').'">', false)
            ->assertSee('<meta name="theme-color" content="#01214c">', false);
    }

    private function assertAssetsExist(string $html, string $url): void
    {
        preg_match_all('#'.preg_quote(asset('images/branding'), '#').'/([\w.-]+)#', $html, $matches);

        $this->assertNotEmpty($matches[1], "No branding images on {$url}");

        foreach (array_unique($matches[1]) as $file) {
            $this->assertFileExists(public_path("images/branding/{$file}"), "Missing {$file} referenced by {$url}");
        }
    }
}
