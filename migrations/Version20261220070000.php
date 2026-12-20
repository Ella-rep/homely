<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Courses : couleur (teinte) personnalisable par rayon.
 */
final class Version20261220070000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Courses : teinte par rayon';
    }

    public function up(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('ALTER TABLE shopping_category ADD hue INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('ALTER TABLE shopping_category DROP hue');
    }

    private function assertPostgres(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );
    }
}
