<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_new_password_must_be_confirmed_strong_and_different(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'Mismatch123',
        ])->assertSessionHasErrors('password');

        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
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
}
