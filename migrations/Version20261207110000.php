<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Liste de courses partagée du foyer (shopping_item).
 */
final class Version20261207110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout de shopping_item (liste de courses du foyer)';
    }

    public function up(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('CREATE TABLE shopping_item (
            id SERIAL NOT NULL,
            foyer_id INT NOT NULL,
            added_by_id INT DEFAULT NULL,
            checked_by_id INT DEFAULT NULL,
            label VARCHAR(120) NOT NULL,
            quantity VARCHAR(40) DEFAULT NULL,
            checked_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_SHOPPING_ITEM_FOYER ON shopping_item (foyer_id)');
        $this->addSql('CREATE INDEX IDX_SHOPPING_ITEM_ADDED_BY ON shopping_item (added_by_id)');
        $this->addSql('CREATE INDEX IDX_SHOPPING_ITEM_CHECKED_BY ON shopping_item (checked_by_id)');
        $this->addSql('ALTER TABLE shopping_item ADD CONSTRAINT FK_SHOPPING_ITEM_FOYER FOREIGN KEY (foyer_id) REFERENCES foyer (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE shopping_item ADD CONSTRAINT FK_SHOPPING_ITEM_ADDED_BY FOREIGN KEY (added_by_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE shopping_item ADD CONSTRAINT FK_SHOPPING_ITEM_CHECKED_BY FOREIGN KEY (checked_by_id) REFERENCES "user" (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('DROP TABLE shopping_item');
    }

    private function assertPostgres(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );
    }
}
