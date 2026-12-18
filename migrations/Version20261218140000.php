<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Courses : icône (emoji) choisie par article, mémorisée dans l'historique.
 */
final class Version20261218140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Courses : colonne icon sur shopping_item et shopping_suggestion';
    }

    public function up(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('ALTER TABLE shopping_item ADD icon VARCHAR(16) DEFAULT NULL');
        $this->addSql('ALTER TABLE shopping_suggestion ADD icon VARCHAR(16) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('ALTER TABLE shopping_item DROP icon');
        $this->addSql('ALTER TABLE shopping_suggestion DROP icon');
    }

    private function assertPostgres(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );
    }
}
