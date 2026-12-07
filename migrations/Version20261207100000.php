<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Les tâches ponctuelles sont exceptionnelles : plus de récurrence (special_task.repeat_every_days supprimée).
 */
final class Version20261207100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'special_task : suppression de repeat_every_days (tâches exceptionnelles, sans récurrence)';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );

        $this->addSql('ALTER TABLE special_task DROP CONSTRAINT CHK_SPECIAL_TASK_REPEAT');
        $this->addSql('ALTER TABLE special_task DROP repeat_every_days');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );

        $this->addSql('ALTER TABLE special_task ADD repeat_every_days INT DEFAULT NULL');
        $this->addSql('ALTER TABLE special_task ADD CONSTRAINT CHK_SPECIAL_TASK_REPEAT CHECK (repeat_every_days IS NULL OR repeat_every_days > 0)');
    }
}
