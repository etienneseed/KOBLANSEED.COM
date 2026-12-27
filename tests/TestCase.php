<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUpTraits()
    {
        $this->ensureTestingDatabase();

        return parent::setUpTraits();
    }

    /**
     * Visit a page with the current session cookie, as a browser would after a redirect.
     *
     * With JSON session serialization the flashed error bag is only rebuilt when the
     * session is read back from storage, which requires the session cookie.
     */
    protected function getWithSession(string $uri): TestResponse
    {
        return $this->withCookie(config('session.cookie'), session()->getId())->get($uri);
    }

    /**
     * Abort before RefreshDatabase can wipe a non-test database (e.g. cached config or exported DB_* variables).
     */
    private function ensureTestingDatabase(): void
    {
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($database !== ':memory:' && ! str_ends_with($database, '_testing')) {
            throw new RuntimeException(
                "Refusing to run tests against database [{$database}]. Use a database whose name ends with \"_testing\" and run `php artisan config:clear`."
            );
        }
    }
}
