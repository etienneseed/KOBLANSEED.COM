<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_renders_shell_for_authenticated_user(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Welcome back, Jane Doe!')
            ->assertSee('jane@example.com')
            ->assertSee('id="appSidebar"', false)
            ->assertSee('class="app-topbar"', false)
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('href="'.route('password.edit').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Log out');
    }

    public function test_dashboard_statistics_are_marked_as_placeholders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('placeholders')
            ->assertSee('Placeholder');
    }

    public function test_user_details_are_escaped(): void
    {
        $user = User::factory()->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_authenticated_pages_are_not_stored_by_the_browser(): void
    {
        $user = User::factory()->create();

        foreach ([route('dashboard'), route('password.edit')] as $url) {
            $cacheControl = $this->actingAs($user)->get($url)->assertOk()->headers->get('Cache-Control');

            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('private', $cacheControl);
        }
    }

    public function test_login_redirects_to_the_dashboard_with_the_users_details(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

        $this->followingRedirects()
            ->post(route('login.store'), ['email' => 'jane@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertViewIs('dashboard')
            ->assertSee('Welcome back, Jane Doe!')
            ->assertSee('jane@example.com');
    }

    public function test_dashboard_shows_account_details_from_the_database(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 27));
        $user = User::factory()->unverified()->create(['created_at' => now()->subDays(10)]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard · '.config('app.name').'</title>', false)
            ->assertSee('Member since')
            ->assertSee('Dec 17, 2026')
            ->assertSee('Days as a member')
            ->assertViewHas('accountStats', fn (array $stats) => $stats[0]['value'] === '10'
                && $stats[2]['value'] === 'Not verified');
    }

    public function test_active_sessions_count_only_the_users_unexpired_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $other = User::factory()->create();

        $session = fn (string $id, ?int $userId, int $minutesAgo) => [
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->subMinutes($minutesAgo)->getTimestamp(),
        ];
        DB::table('sessions')->insert([
            $session('mine-1', $user->id, 1),
            $session('mine-2', $user->id, 30),
            $session('mine-expired', $user->id, config('session.lifetime') + 5),
            $session('theirs', $other->id, 1),
            $session('guest', null, 1),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('accountStats', fn (array $stats) => $stats[1]['value'] === '2');
    }

    public function test_active_sessions_are_not_shown_without_the_database_driver(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertViewHas('accountStats', fn (array $stats) => $stats[1]['value'] === '—');
    }

    public function test_users_only_see_their_own_account_information(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        User::factory()->create(['name' => 'Other Person', 'email' => 'other@example.com']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertSee('jane@example.com')
            ->assertDontSee('Other Person')
            ->assertDontSee('other@example.com');
    }

    public function test_dashboard_never_exposes_password_hashes_or_tokens(): void
    {
        $user = User::factory()->create();
        $user->setRememberToken('secret-remember-token');
        $user->save();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee($user->getAuthPassword(), false)
            ->assertDontSee('secret-remember-token', false);
    }

    public function test_sidebar_links_to_dashboard_change_password_and_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('<title>Change password · '.config('app.name').'</title>', false)
            ->assertSeeInOrder(['id="appSidebar"', route('dashboard'), route('password.edit'), route('logout')], false)
            ->assertSeeInOrder(['href="'.route('password.edit').'"', 'class="sidebar-link active"', 'aria-current="page"'], false);
    }

    public function test_sidebar_is_built_from_the_navigation_config(): void
    {
        config(['navigation.sidebar' => [
            ['heading' => 'Reports', 'items' => [
                ['label' => 'Monthly report', 'route' => 'dashboard', 'icon' => 'bi-graph-up', 'active' => 'none'],
            ]],
        ]]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertSee('Reports')
            ->assertSee('Monthly report')
            ->assertSee('bi-graph-up', false)
            ->assertDontSee('aria-current="page"', false);
    }

    public function test_flashed_error_messages_are_displayed(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['error' => 'Something went wrong.'])
            ->get(route('dashboard'))
            ->assertSee('alert-danger', false)
            ->assertSee('Something went wrong.');
    }
}
