<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Termin ważności odnośnika aktywacyjnego';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD activation_expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        // Links that were already sent get a full day.
        $this->addSql("UPDATE users SET activation_expires_at = CURRENT_TIMESTAMP + INTERVAL '24 hours' WHERE activation_token IS NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users DROP activation_expires_at');
    }
}
