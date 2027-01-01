<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Pola aktywacji konta użytkownika';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD activation_token VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE users ADD activated_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9B1B4826B ON users (activation_token)');
        $this->addSql('UPDATE users SET activated_at = CURRENT_TIMESTAMP WHERE activated_at IS NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_1483A5E9B1B4826B');
        $this->addSql('ALTER TABLE users DROP activation_token');
        $this->addSql('ALTER TABLE users DROP activated_at');
    }
}
