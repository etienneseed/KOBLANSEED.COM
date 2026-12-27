<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Str0ngPassword';

    public function test_sign_up_page_is_shown_to_guests(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(route('login'), false);
    }

    public function test_sign_up_is_linked_from_the_header_and_login_page(): void
    {
        foreach ([route('home'), route('gallery.photos'), route('login')] as $url) {
            $this->get($url)->assertOk()->assertSee('href="'.route('register').'"', false);
        }
    }

    public function test_a_visitor_can_sign_up_and_is_signed_in(): void
    {
        Event::fake([Registered::class]);
        $this->startSession();
        $before = session()->getId();

        $this->post(route('register.store'), $this->payload(['_token' => csrf_token()]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $user = User::where('email', 'new.member@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
        $this->assertSame('New Member', $user->name);
        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertFalse($user->is_admin);
        Event::assertDispatched(Registered::class);

        $this->get(route('dashboard'))->assertOk()->assertSee('New Member');
    }

    public function test_sign_up_cannot_create_an_administrator(): void
    {
        $this->post(route('register.store'), $this->payload(['is_admin' => '1']))->assertRedirect(route('dashboard'));

        $this->assertFalse(User::where('email', 'new.member@example.com')->firstOrFail()->is_admin);
        $this->get(route('moderation.index'))->assertForbidden();
    }

    public function test_email_is_normalised_and_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from(route('register'))
            ->post(route('register.store'), $this->payload(['email' => '  Taken@Example.com ']))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }

    public function test_invalid_details_are_rejected(): void
    {
        $cases = [
            'name' => ['name' => ''],
            'email' => ['email' => 'not-an-email'],
            'password' => ['password' => 'weak', 'password_confirmation' => 'weak'],
        ];

        foreach ($cases as $field => $overrides) {
            $this->post(route('register.store'), $this->payload($overrides))->assertSessionHasErrors($field);
        }

        $this->post(route('register.store'), $this->payload(['password_confirmation' => 'Different123']))
            ->assertSessionHasErrors('password');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_passwords_are_not_echoed_back_after_a_failed_sign_up(): void
    {
        $this->from(route('register'))->post(route('register.store'), $this->payload(['email' => 'bad']));

        $this->get(route('register'))->assertOk()->assertDontSee(self::PASSWORD);
    }

    public function test_signed_in_users_are_redirected_away_from_sign_up(): void
    {
        $this->actingAs(User::factory()->create())->get(route('register'))->assertRedirect(route('dashboard'));
    }

    public function test_sign_up_is_rate_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('register.store'), $this->payload(['email' => 'bad']))->assertStatus(302);
        }

        $this->post(route('register.store'), $this->payload(['email' => 'bad']))->assertTooManyRequests();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => '  New Member ',
            'email' => 'new.member@example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $overrides);
    }
}
