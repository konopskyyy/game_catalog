<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20270101154607 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Tabele ocen, komentarzy i zgłoszeń gier';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE game_comments (
                id UUID NOT NULL,
                content TEXT NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                game_id UUID NOT NULL,
                author_id UUID NOT NULL,
                PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_F4DA690CE48FD905 ON game_comments (game_id)');
        $this->addSql('CREATE INDEX IDX_F4DA690CF675F31B ON game_comments (author_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE game_ratings (
                id UUID NOT NULL,
                value INT NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                game_id UUID NOT NULL,
                user_id UUID NOT NULL,
                PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE UNIQUE INDEX uniq_game_rating_user ON game_ratings (game_id, user_id)');
        $this->addSql('CREATE INDEX IDX_5B7478E6E48FD905 ON game_ratings (game_id)');
        $this->addSql('CREATE INDEX IDX_5B7478E6A76ED395 ON game_ratings (user_id)');
        $this->addSql(<<<'SQL'
            CREATE TABLE game_reports (
                id UUID NOT NULL,
                reason VARCHAR(60) NOT NULL,
                description TEXT NOT NULL,
                contact_email VARCHAR(180) NOT NULL,
                resolved BOOLEAN NOT NULL,
                created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
                resolved_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
                game_id UUID NOT NULL,
                reporter_id UUID DEFAULT NULL,
                PRIMARY KEY (id)
            )
        SQL);
        $this->addSql('CREATE INDEX IDX_64DDD86AE48FD905 ON game_reports (game_id)');
        $this->addSql('CREATE INDEX IDX_64DDD86AE1CFE6F5 ON game_reports (reporter_id)');
        $this->addSql(<<<'SQL'
            ALTER TABLE
                game_comments
            ADD
                CONSTRAINT FK_F4DA690CE48FD905 FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
                game_comments
            ADD
                CONSTRAINT FK_F4DA690CF675F31B FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
                game_ratings
            ADD
                CONSTRAINT FK_5B7478E6E48FD905 FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
                game_ratings
            ADD
                CONSTRAINT FK_5B7478E6A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
                game_reports
            ADD
                CONSTRAINT FK_64DDD86AE48FD905 FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE NOT DEFERRABLE
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE
                game_reports
            ADD
                CONSTRAINT FK_64DDD86AE1CFE6F5 FOREIGN KEY (reporter_id) REFERENCES users (id) ON DELETE
            SET
                NULL NOT DEFERRABLE
        SQL);
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE game_comments DROP CONSTRAINT FK_F4DA690CE48FD905');
        $this->addSql('ALTER TABLE game_comments DROP CONSTRAINT FK_F4DA690CF675F31B');
        $this->addSql('ALTER TABLE game_ratings DROP CONSTRAINT FK_5B7478E6E48FD905');
        $this->addSql('ALTER TABLE game_ratings DROP CONSTRAINT FK_5B7478E6A76ED395');
        $this->addSql('ALTER TABLE game_reports DROP CONSTRAINT FK_64DDD86AE48FD905');
        $this->addSql('ALTER TABLE game_reports DROP CONSTRAINT FK_64DDD86AE1CFE6F5');
        $this->addSql('DROP TABLE game_comments');
        $this->addSql('DROP TABLE game_ratings');
        $this->addSql('DROP TABLE game_reports');
    }
}
