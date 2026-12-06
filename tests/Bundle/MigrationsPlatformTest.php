<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Tests\Bundle;

use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Exception\AbortMigration;
use Masilia\Bundle\IbexaSites\Migrations\Version20261115000000;
use Masilia\Bundle\IbexaSites\Migrations\Version20261116000000;
use Masilia\Bundle\IbexaSites\Migrations\Version20261119000000;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/** The tables are written for MySQL and MariaDB: another platform is told so, not given a broken table. */
final class MigrationsPlatformTest extends TestCase
{
    public function testEveryMigrationRefusesAPlatformThatIsNotMySql(): void
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach ([Version20261115000000::class, Version20261116000000::class, Version20261119000000::class] as $class) {
            try {
                (new $class($connection, new NullLogger()))->up($connection->createSchemaManager()->introspectSchema());
                self::fail($class.' ran on SQLite');
            } catch (AbortMigration $e) {
                self::assertStringContainsString('MySQL and MariaDB only', $e->getMessage(), $class);
            }
        }
    }
}
