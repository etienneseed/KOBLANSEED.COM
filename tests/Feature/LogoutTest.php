<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_out_and_sees_a_success_message(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'You have been signed out.');

        $this->assertGuest();
        $this->getWithSession(route('login'))->assertSee('You have been signed out.');
    }

    public function test_logout_invalidates_the_session_and_regenerates_the_csrf_token(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['sensitive' => 'value'])
            ->get(route('dashboard'))
            ->assertOk();

        $sessionId = session()->getId();
        $csrfToken = session()->token();

        $this->post(route('logout'));

        $this->assertGuest();
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($csrfToken, session()->token());
        $this->assertFalse(session()->has('sensitive'));
    }

    public function test_protected_pages_are_inaccessible_after_logout(): void
    {
        $this->actingAs(User::factory()->create())->post(route('logout'));

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('password.edit'))->assertRedirect(route('login'));
    }

    public function test_logout_requires_post(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/logout')
            ->assertMethodNotAllowed();

        $this->assertAuthenticated();
    }

    public function test_guests_cannot_log_out(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }
}
