<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class TestDatabaseGuardTest extends TestCase
{
    public function test_the_suite_runs_on_the_in_memory_database(): void
    {
        $this->ensureInMemoryDatabase();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    #[DataProvider('unsafeDatabases')]
    public function test_any_other_database_is_refused(array $config): void
    {
        config($config);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Tests stopped');

        $this->ensureInMemoryDatabase();
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function unsafeDatabases(): array
    {
        return [
            'mysql' => [['database.default' => 'mysql']],
            'sqlite file' => [['database.connections.sqlite.database' => '/tmp/real.sqlite']],
            'database url' => [['database.connections.sqlite.url' => 'mysql://user@localhost/real']],
        ];
    }
}
