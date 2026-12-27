<?php

namespace App\Providers;

use App\Models\User;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::define('moderate-media', fn (User $user) => $user->is_admin);

        RateLimiter::for('media-uploads', fn (Request $request) => Limit::perMinute((int) config('media.uploads_per_minute'))
            ->by((string) ($request->user()?->id ?: $request->ip())));

        // Generate https:// links (including password reset emails) in production even behind a
        // proxy that terminates HTTPS. The host is already limited to APP_URL's domain by trustHosts().
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(8)->letters()->mixedCase()->numbers()->rules([
            // bcrypt ignores everything after the first 72 bytes.
            function (string $attribute, mixed $value, Closure $fail) {
                if (strlen((string) $value) > 72) {
                    $fail('The :attribute must not be longer than 72 bytes.');
                }
            },
        ]));
    }
}
