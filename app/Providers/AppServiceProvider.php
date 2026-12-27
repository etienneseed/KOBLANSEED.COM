<?php

namespace App\Providers;

use Closure;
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
        // In production, generated links (including password reset emails) always use APP_URL,
        // even behind a proxy or load balancer that terminates HTTPS.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));

            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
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
