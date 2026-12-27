<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_create_command_creates_a_user_with_a_hashed_password(): void
    {
        $this->artisan('user:create')
            ->expectsQuestion('Name', 'Jane Admin')
            ->expectsQuestion('Email address', ' Jane@Example.com ')
            ->expectsQuestion('Password', 'Secret12345')
            ->expectsQuestion('Confirm password', 'Secret12345')
            ->expectsOutput('Created user jane@example.com.')
            ->assertSuccessful();

        $user = User::where('email', 'jane@example.com')->firstOrFail();
        $this->assertSame('Jane Admin', $user->name);
        $this->assertNotSame('Secret12345', $user->password);
        $this->assertTrue(Hash::check('Secret12345', $user->password));
    }

    public function test_user_create_command_keeps_spaces_in_passwords(): void
    {
        $this->artisan('user:create')
            ->expectsQuestion('Name', 'Spacey')
            ->expectsQuestion('Email address', 'spacey@example.com')
            ->expectsQuestion('Password', ' Secret12345 ')
            ->expectsQuestion('Confirm password', ' Secret12345 ')
            ->assertSuccessful();

        $this->assertTrue(Hash::check(' Secret12345 ', User::firstWhere('email', 'spacey@example.com')->password));
    }

    public function test_user_create_command_rejects_weak_passwords_and_duplicate_emails(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->artisan('user:create')
            ->expectsQuestion('Name', 'Someone')
            ->expectsQuestion('Email address', 'taken@example.com')
            ->expectsQuestion('Password', 'weak')
            ->expectsQuestion('Confirm password', 'weak')
            ->expectsOutput('The email has already been taken.')
            ->assertFailed();

        $this->assertSame(1, User::count());
    }

    public function test_seeder_does_not_create_the_demo_user_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_production_links_use_app_url_and_https(): void
    {
        config(['app.url' => 'https://koblanseed.example']);
        $this->app['env'] = 'production';

        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('https://koblanseed.example/reset-password/abc', route('password.reset', 'abc'));
    }
}
