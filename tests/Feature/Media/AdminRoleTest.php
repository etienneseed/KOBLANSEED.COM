<?php

namespace Tests\Feature\Media;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_are_not_admins_and_is_admin_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'Secret12345', 'is_admin' => true]);

        $this->assertFalse($user->refresh()->is_admin);
    }

    public function test_user_create_admin_option_creates_an_administrator(): void
    {
        $this->artisan('user:create --admin')
            ->expectsQuestion('Name', 'Admin')
            ->expectsQuestion('Email address', 'admin@example.com')
            ->expectsQuestion('Password', 'Secret12345')
            ->expectsQuestion('Confirm password', 'Secret12345')
            ->expectsOutput('Created administrator admin@example.com.')
            ->assertSuccessful();

        $this->assertTrue(User::firstWhere('email', 'admin@example.com')->is_admin);
    }

    public function test_user_admin_command_grants_and_revokes_access(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);

        $this->artisan('user:admin', ['email' => 'Jane@Example.com'])->assertSuccessful();
        $this->assertTrue($user->refresh()->is_admin);

        $this->artisan('user:admin', ['email' => 'jane@example.com', '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->refresh()->is_admin);

        $this->artisan('user:admin', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_user_media_relationships(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->for($user)->create();

        $this->assertTrue($user->media->first()->is($media));
        $this->assertTrue($media->user->is($user));
    }
}
