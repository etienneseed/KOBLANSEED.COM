<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Auth\ResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_STATUS = 'If an account exists for that email address, a password reset link has been sent to it.';

    public function test_reset_link_is_sent_to_existing_user(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', self::GENERIC_STATUS);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, route('password.reset', $notification->token))
                && Password::broker()->tokenExists($user, $notification->token);
        });
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_email_is_rendered_and_sent_through_the_mailer(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);

        $this->post(route('password.email'), ['email' => $user->email]);

        // phpunit.xml uses the in-memory "array" mailer, so no SMTP server is needed.
        $messages = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);

        $email = $messages->first()->getOriginalMessage();
        $this->assertSame('jane@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame(config('mail.from.address'), $email->getFrom()[0]->getAddress());
        $this->assertSame('Reset your '.config('app.name').' password', $email->getSubject());
        $this->assertStringContainsString(url('reset-password').'/', $email->getHtmlBody());
        $this->assertStringContainsString('will expire in 60 minutes', $email->getTextBody());
    }

    public function test_repeated_requests_within_the_throttle_window_send_one_email_and_the_same_response(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status', self::GENERIC_STATUS);
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status', self::GENERIC_STATUS);

        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    }

    public function test_unknown_email_gets_the_same_response(): void
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', self::GENERIC_STATUS)
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();

        $this->get(route('password.request'))->assertSee(self::GENERIC_STATUS);
    }

    public function test_reset_link_request_requires_valid_email(): void
    {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'not-an-email'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        $this->getWithSession(route('password.request'))->assertSee('is-invalid', false);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Event::fake([PasswordReset::class]);
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'))->assertSessionHas('status', __('passwords.reset'));

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->assertFalse(Password::broker()->tokenExists($user, $token));
        Event::assertDispatched(PasswordReset::class);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $url = route('password.reset', ['token' => 'invalid', 'email' => $user->email]);

        $this->from($url)
            ->post(route('password.store'), [
                'token' => 'invalid',
                'email' => $user->email,
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect($url)
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->getWithSession($url)->assertSee('This password reset link is invalid or has expired.');
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors(['email' => 'This password reset link is invalid or has expired. Please request a new one.']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_token_cannot_be_used_for_another_email(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $other->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $other->fresh()->password));
    }

    public function test_reset_submission_requires_token_and_valid_email(): void
    {
        $this->post(route('password.store'), [
            'email' => 'not-an-email',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors(['token', 'email']);
    }

    public function test_token_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);
        $payload = ['token' => $token, 'email' => $user->email];

        $this->post(route('password.store'), $payload + [
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $this->post(route('password.store'), $payload + [
            'password' => 'AnotherPassword456',
            'password_confirmation' => 'AnotherPassword456',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_password_is_stored_as_a_bcrypt_hash(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $stored = $user->fresh()->getAuthPassword();
        $this->assertNotSame('NewPassword123', $stored);
        $this->assertSame('bcrypt', Hash::info($stored)['algoName']);
        $this->assertTrue(Hash::check('NewPassword123', $stored));
    }

    public function test_user_can_log_in_with_the_new_password_only(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.store'), [
            'token' => Password::broker()->createToken($user),
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ]);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'NewPassword123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_new_password_must_be_confirmed_and_strong(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'Different123',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_reset_link_requests_do_not_consume_the_reset_submission_limit(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->post(route('password.email'), ['email' => $user->email]);
        }

        $this->post(route('password.email'), ['email' => $user->email])->assertTooManyRequests();

        $this->post(route('password.store'), [
            'token' => Password::broker()->createToken($user),
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
    }

    public function test_stored_sessions_are_cleared_when_the_password_is_reset(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'old-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);

        $this->post(route('password.store'), [
            'token' => Password::broker()->createToken($user),
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', ['id' => 'old-device']);
    }
}
