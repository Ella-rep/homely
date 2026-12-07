<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Courses : rayon par article (shopping_item.category) + historique des articles (shopping_suggestion).
 */
final class Version20261207120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Courses : rayons et suggestions';
    }

    public function up(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql("ALTER TABLE shopping_item ADD category VARCHAR(40) DEFAULT 'Autre' NOT NULL");

        $this->addSql('CREATE TABLE shopping_suggestion (
            id SERIAL NOT NULL,
            foyer_id INT NOT NULL,
            label VARCHAR(120) NOT NULL,
            label_key VARCHAR(120) NOT NULL,
            category VARCHAR(40) NOT NULL,
            use_count INT NOT NULL,
            last_used_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_SHOPPING_SUGGESTION_FOYER ON shopping_suggestion (foyer_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_SHOPPING_SUGGESTION_FOYER_KEY ON shopping_suggestion (foyer_id, label_key)');
        $this->addSql('ALTER TABLE shopping_suggestion ADD CONSTRAINT FK_SHOPPING_SUGGESTION_FOYER FOREIGN KEY (foyer_id) REFERENCES foyer (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        // Reprend les articles déjà saisis comme historique.
        $this->addSql("INSERT INTO shopping_suggestion (foyer_id, label, label_key, category, use_count, last_used_at)
            SELECT foyer_id, MIN(label), LOWER(TRIM(label)), 'Autre', COUNT(*), MAX(created_at)
            FROM shopping_item GROUP BY foyer_id, LOWER(TRIM(label))");
    }

    public function down(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('DROP TABLE shopping_suggestion');
        $this->addSql('ALTER TABLE shopping_item DROP category');
    }

    private function assertPostgres(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );
    }
}
