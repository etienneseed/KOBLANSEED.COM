<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_required_fields_and_links(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('type="email" id="email" name="email"', false)
            ->assertSee('type="password" id="password" name="password"', false)
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertSee('Log in');
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertViewIs('auth.forgot-password')
            ->assertSee('action="'.route('password.email').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('type="email" id="email" name="email"', false)
            ->assertSee('Email password reset link')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Back to login');
    }

    public function test_reset_password_page_renders_with_token_and_email(): void
    {
        $this->get(route('password.reset', ['token' => 'sample-token', 'email' => 'jane@example.com']))
            ->assertOk()
            ->assertViewIs('auth.reset-password')
            ->assertSee('action="'.route('password.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="token" value="sample-token"', false)
            ->assertSee('value="jane@example.com"', false)
            ->assertSee('readonly', false)
            ->assertSee('type="password" id="password" name="password"', false)
            ->assertSee('type="password" id="password_confirmation" name="password_confirmation"', false)
            ->assertSee('Reset password');
    }

    public function test_change_password_page_requires_authentication(): void
    {
        $this->get(route('password.edit'))->assertRedirect(route('login'));
    }

    public function test_change_password_page_renders_for_authenticated_user(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('password.edit'))
            ->assertOk()
            ->assertViewIs('auth.change-password')
            ->assertSee('action="'.route('password.update').'"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('type="password" id="current_password" name="current_password"', false)
            ->assertSee('type="password" id="password" name="password"', false)
            ->assertSee('type="password" id="password_confirmation" name="password_confirmation"', false)
            ->assertSee('Update password');
    }

    public function test_guest_pages_redirect_authenticated_users_to_dashboard(): void
    {
        $user = User::factory()->create();

        foreach ([route('login'), route('password.request'), route('password.reset', 'sample-token')] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));
        }
    }
}
