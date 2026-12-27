<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_renders_shell_for_authenticated_user(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Welcome back, Jane Doe!')
            ->assertSee('jane@example.com')
            ->assertSee('id="appSidebar"', false)
            ->assertSee('class="app-topbar"', false)
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('href="'.route('password.edit').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Log out');
    }

    public function test_dashboard_statistics_are_marked_as_placeholders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('placeholders')
            ->assertSee('Placeholder');
    }

    public function test_user_details_are_escaped(): void
    {
        $user = User::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
    }

    public function test_guests_cannot_access_logout(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_authenticated_pages_are_not_stored_by_the_browser(): void
    {
        $user = User::factory()->create();

        foreach ([route('dashboard'), route('password.edit')] as $url) {
            $cacheControl = $this->actingAs($user)->get($url)->assertOk()->headers->get('Cache-Control');

            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('private', $cacheControl);
        }
    }
}
