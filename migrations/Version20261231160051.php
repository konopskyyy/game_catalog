<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Newsletter subscribers.
 */
final class Version20261231160051 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tabela zapisów na newsletter';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE newsletter_subscribers (
                id UUID NOT NULL,
                token VARCHAR(64) NOT NULL,
                confirmed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                email VARCHAR(180) NOT NULL,
                PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_192349635F37A13B ON newsletter_subscribers (token)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_19234963E7927C74 ON newsletter_subscribers (email)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE newsletter_subscribers');
    }
}
