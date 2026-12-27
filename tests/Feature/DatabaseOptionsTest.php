<?php

namespace Tests\Feature;

use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Tests\TestCase;

#[RequiresPhpExtension('pdo_mysql')]
class DatabaseOptionsTest extends TestCase
{
    #[DataProvider('connections')]
    public function test_queries_take_one_trip_and_hold_one_statement(string $connection): void
    {
        $options = config("database.connections.{$connection}.options");

        $this->assertTrue($options[PDO::ATTR_EMULATE_PREPARES]);
        $this->assertFalse($options[PDO::MYSQL_ATTR_MULTI_STATEMENTS]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function connections(): array
    {
        return ['mysql' => ['mysql'], 'mariadb' => ['mariadb']];
    }
}
