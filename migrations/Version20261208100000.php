<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Courses : rayons personnalisables par foyer (les rayons par défaut sont créés au premier accès).
 */
final class Version20261208100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Courses : rayons par foyer';
    }

    public function up(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('CREATE TABLE shopping_category (
            id SERIAL NOT NULL,
            foyer_id INT NOT NULL,
            label VARCHAR(40) NOT NULL,
            position INT NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_SHOPPING_CATEGORY_FOYER ON shopping_category (foyer_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_SHOPPING_CATEGORY_FOYER_LABEL ON shopping_category (foyer_id, label)');
        $this->addSql('ALTER TABLE shopping_category ADD CONSTRAINT FK_SHOPPING_CATEGORY_FOYER FOREIGN KEY (foyer_id) REFERENCES foyer (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('DROP TABLE shopping_category');
    }

    private function assertPostgres(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );
    }
}
