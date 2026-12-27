<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_session_is_regenerated_on_login(): void
    {
        $user = User::factory()->create();
        $this->startSession();
        $before = session()->getId();

        $this->post(route('login.store'), ['_token' => csrf_token(), 'email' => $user->email, 'password' => 'password']);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_remember_me_sets_a_remember_cookie(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
            ->assertRedirect(route('dashboard'))
            ->assertCookie(Auth::guard('web')->getRecallerName());

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_login_without_remember_me_does_not_set_a_remember_cookie(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'))
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());

        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_remember_cookie_authenticates_a_new_session(): void
    {
        $user = User::factory()->create();
        $user->setRememberToken('remember-token-value');
        $user->save();

        $this->withCookie(
            Auth::guard('web')->getRecallerName(),
            $user->getAuthIdentifier().'|remember-token-value|'.$user->getAuthPassword()
        )->get(route('dashboard'))->assertOk();

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_redirects_to_intended_page(): void
    {
        $user = User::factory()->create();

        $this->get(route('password.edit'))->assertRedirect(route('login'));

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('password.edit'));
    }

    public function test_invalid_password_shows_generic_error_and_keeps_email(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.failed')])
            ->assertSessionHasInput('email', $user->email)
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();

        $this->getWithSession(route('login'))
            ->assertSee(__('auth.failed'))
            ->assertSee('Please correct the errors below and try again.')
            ->assertSee('is-invalid', false)
            ->assertSee('value="'.$user->email.'"', false);
    }

    public function test_unknown_email_gets_same_error_as_wrong_password(): void
    {
        $this->post(route('login.store'), ['email' => 'nobody@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_rejects_invalid_email_format(): void
    {
        User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => 'not-an-email', 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'The email field must be a valid email address.'])
            ->assertSessionDoesntHaveErrors('password');

        $this->assertGuest();
        $this->getWithSession(route('login'))->assertSee('The email field must be a valid email address.');
    }

    public function test_login_is_rate_limited_after_too_many_failed_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_authenticated_users_cannot_post_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_one_ip_cannot_try_many_accounts_without_limit(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post(route('login.store'), ['email' => "user{$i}@example.com", 'password' => 'wrong-password'])
                ->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), ['email' => 'user20@example.com', 'password' => 'wrong-password'])
            ->assertTooManyRequests();
    }
}
