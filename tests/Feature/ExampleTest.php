<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_home_page_sends_guests_to_login_via_the_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');

        $this->followingRedirects()->get('/')->assertOk()->assertViewIs('auth.login');
    }
}
