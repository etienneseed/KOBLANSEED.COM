<?php

namespace App\Providers;

use Closure;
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
