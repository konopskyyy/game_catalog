<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Akceptacje regulaminu przez użytkowników';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE terms_acceptances (id UUID NOT NULL, document_slug VARCHAR(100) NOT NULL, document_title VARCHAR(180) NOT NULL, document_content TEXT NOT NULL, accepted_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, user_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_8F6F67F1A76ED395 ON terms_acceptances (user_id)');
        $this->addSql('ALTER TABLE terms_acceptances ADD CONSTRAINT FK_8F6F67F1A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE terms_acceptances');
    }
}
