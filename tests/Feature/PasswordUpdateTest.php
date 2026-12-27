<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->get(route('password.edit'))->assertSee('Your password has been updated.');
    }

    public function test_current_password_must_be_correct(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->getWithSession(route('password.edit'))
            ->assertSee('The password is incorrect.')
            ->assertSee('is-invalid', false);
    }

    public function test_new_password_must_be_confirmed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'Mismatch123',
        ])->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_weak_new_passwords_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach (['Sh0rt', 'alllowercase123', 'NoNumbersHere', '12345678'] as $weak) {
            $this->put(route('password.update'), [
                'current_password' => 'password',
                'password' => $weak,
                'password_confirmation' => $weak,
            ])->assertSessionHasErrors('password');
        }

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_differ_from_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'Current123']);

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'Current123',
            'password' => 'Current123',
            'password_confirmation' => 'Current123',
        ])->assertSessionHasErrors(['password' => 'The new password must be different from your current password.']);
    }

    public function test_current_password_is_required(): void
    {
        $this->actingAs(User::factory()->create())->put(route('password.update'), [
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasErrors('current_password');
    }

    public function test_submitted_passwords_are_never_echoed_back(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('password.edit'))->put(route('password.update'), [
            'current_password' => 'WrongSecret987',
            'password' => 'NewSecret654',
            'password_confirmation' => 'OtherSecret321',
        ])->assertSessionHasErrors(['current_password', 'password']);

        $this->getWithSession(route('password.edit'))
            ->assertSee('is-invalid', false)
            ->assertDontSee('WrongSecret987')
            ->assertDontSee('NewSecret654')
            ->assertDontSee('OtherSecret321');
    }

    public function test_new_password_is_stored_as_a_bcrypt_hash(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasNoErrors();

        $stored = $user->fresh()->getAuthPassword();
        $this->assertNotSame('NewPassword123', $stored);
        $this->assertSame('bcrypt', Hash::info($stored)['algoName']);
        $this->assertTrue(Hash::check('NewPassword123', $stored));
    }

    public function test_current_session_stays_signed_in_after_the_change(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));

        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('password.edit'));

        $this->get(route('dashboard'))->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_only_the_new_password_authenticates_after_the_change(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasNoErrors();

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'NewPassword123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_remember_me_cookies_from_other_devices_stop_working(): void
    {
        $user = User::factory()->create();
        $user->setRememberToken('other-device-token');
        $user->save();
        $staleCookie = $user->getAuthIdentifier().'|other-device-token|'.$user->getAuthPassword();

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasNoErrors();

        $this->post(route('logout'));
        $this->flushSession();

        $this->withCookie(Auth::guard('web')->getRecallerName(), $staleCookie)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guests_cannot_open_the_change_password_page(): void
    {
        $this->get(route('password.edit'))->assertRedirect(route('login'));
    }

    public function test_guests_cannot_change_password(): void
    {
        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertRedirect(route('login'));
    }

    public function test_other_sessions_are_signed_out_when_the_password_changes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->forceFill(['password' => 'ChangedElsewhere123'])->save();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_new_password_longer_than_bcrypt_limit_is_rejected(): void
    {
        $user = User::factory()->create();
        $tooLong = 'Aa1'.str_repeat('é', 35);

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => $tooLong,
            'password_confirmation' => $tooLong,
        ])->assertSessionHasErrors(['password' => 'The password must not be longer than 72 bytes.']);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_stored_sessions_are_cleared_when_the_password_changes(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $other = User::factory()->create();
        DB::table('sessions')->insert([
            ['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp()],
            ['id' => 'someone-else', 'user_id' => $other->id, 'payload' => '', 'last_activity' => now()->getTimestamp()],
        ]);

        $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'someone-else']);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => session()->getId(), 'user_id' => $user->id]);
    }
}
