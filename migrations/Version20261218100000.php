<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * PWA : abonnements Web Push (notifications + pastille sur l'icône).
 */
final class Version20261218100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'PWA : table push_subscription';
    }

    public function up(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('CREATE TABLE push_subscription (
            id SERIAL NOT NULL,
            user_id INT NOT NULL,
            endpoint VARCHAR(1000) NOT NULL,
            public_key VARCHAR(255) NOT NULL,
            auth_token VARCHAR(64) NOT NULL,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_PUSH_SUBSCRIPTION_ENDPOINT ON push_subscription (endpoint)');
        $this->addSql('CREATE INDEX IDX_PUSH_SUBSCRIPTION_USER ON push_subscription (user_id)');
        $this->addSql('ALTER TABLE push_subscription ADD CONSTRAINT FK_PUSH_SUBSCRIPTION_USER FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->assertPostgres();

        $this->addSql('DROP TABLE push_subscription');
    }

    private function assertPostgres(): void
    {
        $this->abortIf(
            !$this->connection->getDatabasePlatform() instanceof PostgreSQLPlatform,
            'Cette migration cible PostgreSQL uniquement.'
        );
    }
}
