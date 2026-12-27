<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_have_run(): void
    {
        $this->artisan('migrate:status')
            ->expectsOutputToContain('0001_01_01_000000_create_users_table')
            ->assertSuccessful();
    }

    public function test_users_table_has_required_columns(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasColumns('users', [
            'id',
            'name',
            'email',
            'email_verified_at',
            'password',
            'remember_token',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_email_verified_at_is_nullable(): void
    {
        $user = User::factory()->unverified()->create();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->create(['email' => 'jane@example.com']);
    }

    public function test_email_uniqueness_is_case_insensitive(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $this->expectException(UniqueConstraintViolationException::class);

        User::factory()->create(['email' => 'JANE@example.com']);
    }

    public function test_password_reset_tokens_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
        $this->assertTrue(Schema::hasColumns('password_reset_tokens', ['email', 'token', 'created_at']));
    }

    public function test_password_broker_creates_and_validates_reset_tokens(): void
    {
        $user = User::factory()->create();
        $broker = Password::broker();

        $token = $broker->createToken($user);

        $this->assertTrue($broker->tokenExists($user, $token));
        $this->assertFalse($broker->tokenExists($user, 'invalid-token'));

        $storedToken = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        $this->assertNotNull($storedToken);
        $this->assertNotSame($token, $storedToken);
    }

    public function test_sessions_table_exists_for_database_sessions(): void
    {
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasColumns('sessions', ['id', 'user_id', 'payload', 'last_activity']));
    }
}
