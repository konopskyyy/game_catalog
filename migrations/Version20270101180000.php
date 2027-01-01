<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Nazwy typów gier w słowniku oraz screeny i wideo gier';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE dictionary_entries ADD label VARCHAR(60) DEFAULT NULL');
        $labels = ['action' => 'Akcja', 'metroidvania' => 'Metroidvania', 'platformer' => 'Platformówka', 'roguelike' => 'Roguelike', 'rpg' => 'RPG', 'simulation' => 'Symulacja', 'strategy' => 'Strategia'];
        foreach ($labels as $value => $label) {
            $this->addSql('UPDATE dictionary_entries SET label = ? WHERE key = ? AND value = ?', [$label, 'type', $value]);
        }

        $this->addSql('CREATE TABLE game_media (id UUID NOT NULL, path VARCHAR(255) NOT NULL, type VARCHAR(10) NOT NULL, game_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_581FD883E48FD905 ON game_media (game_id)');
        $this->addSql('ALTER TABLE game_media ADD CONSTRAINT FK_581FD883E48FD905 FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE game_media');
        $this->addSql('ALTER TABLE dictionary_entries DROP label');
    }
}
