<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101100200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tabela ustawień serwisu z domyślnym adresem Patronite';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE settings (
                id UUID NOT NULL,
                key VARCHAR(100) NOT NULL,
                value TEXT NOT NULL,
                PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E545A0C58A90ABA9 ON settings (key)');
        $this->addSql("INSERT INTO settings (id, key, value) VALUES ('018f0000-0000-7000-8000-000000000004', 'support.patronite_url', 'https://patronite.pl/')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE settings');
    }
}
