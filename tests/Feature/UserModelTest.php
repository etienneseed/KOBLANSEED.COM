<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_implements_authentication_contracts(): void
    {
        $user = new User;

        $this->assertInstanceOf(Authenticatable::class, $user);
        $this->assertInstanceOf(CanResetPassword::class, $user);
    }

    public function test_password_is_hashed_automatically(): void
    {
        $user = User::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret-password',
        ]);

        $storedPassword = $user->fresh()->getAuthPassword();

        $this->assertNotSame('secret-password', $storedPassword);
        $this->assertTrue(Hash::check('secret-password', $storedPassword));
        $this->assertTrue(Hash::isHashed($storedPassword));
    }

    public function test_password_and_remember_token_are_hidden_from_serialization(): void
    {
        $user = User::factory()->create();

        $array = $user->toArray();
        $json = $user->toJson();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
        $this->assertStringNotContainsString('password', $json);
        $this->assertStringNotContainsString('remember_token', $json);
        $this->assertArrayHasKey('email', $array);
    }

    public function test_only_fillable_attributes_are_mass_assignable(): void
    {
        $this->assertSame(['name', 'email', 'password'], (new User)->getFillable());

        $user = User::create([
            'id' => 9999,
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret-password',
            'email_verified_at' => now(),
            'remember_token' => 'injected-token',
        ])->fresh();

        $this->assertNotSame(9999, $user->id);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->remember_token);
    }

    public function test_email_verified_at_is_cast_to_datetime(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(\DateTimeInterface::class, $user->email_verified_at);
    }

    public function test_web_guard_uses_session_driver_with_eloquent_user_provider(): void
    {
        $this->assertSame('web', config('auth.defaults.guard'));
        $this->assertSame('session', config('auth.guards.web.driver'));
        $this->assertSame('users', config('auth.guards.web.provider'));
        $this->assertSame('eloquent', config('auth.providers.users.driver'));
        $this->assertSame(User::class, config('auth.providers.users.model'));
        $this->assertSame('password_reset_tokens', config('auth.passwords.users.table'));
    }

    public function test_bcrypt_is_the_password_hashing_driver(): void
    {
        $this->assertSame('bcrypt', config('hashing.driver'));
        $this->assertSame('bcrypt', password_get_info(Hash::make('secret-password'))['algoName']);
    }

    public function test_user_credentials_are_validated_by_the_web_guard(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->assertTrue(Auth::validate(['email' => $user->email, 'password' => 'secret-password']));
        $this->assertFalse(Auth::validate(['email' => $user->email, 'password' => 'wrong-password']));
    }
}
