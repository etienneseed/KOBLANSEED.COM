<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_authenticated_pages_send_security_headers(): void
    {
        $responses = [
            $this->get(route('login')),
            $this->get(route('password.reset', ['token' => 'abc', 'email' => 'jane@example.com'])),
            $this->actingAs(User::factory()->create())->get(route('dashboard')),
        ];

        foreach ($responses as $response) {
            $response->assertOk()
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }
}
