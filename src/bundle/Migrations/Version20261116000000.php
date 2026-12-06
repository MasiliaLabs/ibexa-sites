<?php

declare(strict_types=1);

namespace Masilia\Bundle\IbexaSites\Migrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * The contact email and the postal address of a site (what its pages and emails show).
 *
 * @internal
 */
final class Version20261116000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds the email and the address of a site to masilia_site.';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'masilia/ibexa-sites keeps its tables for MySQL and MariaDB only: it cannot create them on this platform.');

        // `ADD COLUMN IF NOT EXISTS` is MariaDB's: the schema says what is there, which MySQL understands too.
        // On a new database (`--dry-run`, `--write-sql`) the table is not there yet: the columns are to be added.
        $table = $schema->hasTable('masilia_site') ? $schema->getTable('masilia_site') : null;
        foreach (['email', 'address'] as $column) {
            if ($table === null || !$table->hasColumn($column)) {
                $this->addSql(sprintf('ALTER TABLE masilia_site ADD COLUMN %s VARCHAR(255) DEFAULT NULL', $column));
            }
        }
    }

    public function down(Schema $schema): void
    {
        $table = $schema->hasTable('masilia_site') ? $schema->getTable('masilia_site') : null;
        foreach (['email', 'address'] as $column) {
            if ($table !== null && $table->hasColumn($column)) {
                $this->addSql(sprintf('ALTER TABLE masilia_site DROP COLUMN %s', $column));
            }
        }
    }
}
