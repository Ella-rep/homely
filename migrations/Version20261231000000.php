<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Mode vacances : périodes de pause par foyer.
 */
final class Version20261231000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mode vacances : périodes par foyer';
    }

    public function up(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('CREATE TABLE vacation_period (id SERIAL NOT NULL, foyer_id INT NOT NULL, started_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, ended_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_VACATION_PERIOD_FOYER ON vacation_period (foyer_id)');
        $this->addSql('ALTER TABLE vacation_period ADD CONSTRAINT FK_VACATION_PERIOD_FOYER FOREIGN KEY (foyer_id) REFERENCES foyer (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql("COMMENT ON COLUMN vacation_period.started_at IS '(DC2Type:datetime_immutable)'");
        $this->addSql("COMMENT ON COLUMN vacation_period.ended_at IS '(DC2Type:datetime_immutable)'");
    }

    public function down(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('DROP TABLE vacation_period');
    }

    private function assertPostgres(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );
    }
}
