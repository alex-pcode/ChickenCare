<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Runs before RefreshDatabase and friends, which drop every table they can reach.
     *
     * @return array<class-string, class-string>
     */
    protected function setUpTraits(): array
    {
        $this->ensureInMemoryDatabase();

        return parent::setUpTraits();
    }

    /**
     * Refuse to run against anything but the throwaway in-memory database.
     */
    protected function ensureInMemoryDatabase(): void
    {
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");
        $database = config("database.connections.{$connection}.database");
        $url = config("database.connections.{$connection}.url");

        if (! $this->app->environment('testing') || $driver !== 'sqlite' || $database !== ':memory:' || filled($url)) {
            throw new RuntimeException(
                "Tests stopped: they would run on [{$connection}: {$database}] in the [{$this->app->environment()}] environment, not on the in-memory test database. Check for exported .env values and run php artisan config:clear."
            );
        }
    }
}
