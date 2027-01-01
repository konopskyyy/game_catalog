<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101100100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tabela dokumentów prawnych z początkową treścią lorem ipsum';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE legal_documents (
                id UUID NOT NULL,
                slug VARCHAR(100) NOT NULL,
                title VARCHAR(180) NOT NULL,
                content TEXT NOT NULL,
                sort_order INT NOT NULL,
                published BOOLEAN NOT NULL,
                PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX UNIQ_4E794DD9989D9B62 ON legal_documents (slug)');

        $documents = [
            ['018f0000-0000-7000-8000-000000000001', 'regulamin', 'Regulamin'],
            ['018f0000-0000-7000-8000-000000000002', 'polityka-prywatnosci', 'Polityka prywatności'],
            ['018f0000-0000-7000-8000-000000000003', 'polityka-cookies', 'Polityka cookies'],
        ];

        $position = 1;
        foreach ($documents as [$id, $slug, $title]) {
            $content = $title.' — Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.'
                ."\n\nUt enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur."
                ."\n\nExcepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.";

            $this->addSql(
                'INSERT INTO legal_documents (id, slug, title, content, sort_order, published) VALUES (?, ?, ?, ?, ?, true)',
                [$id, $slug, $title, $content, $position],
            );
            ++$position;
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE legal_documents');
    }
}
