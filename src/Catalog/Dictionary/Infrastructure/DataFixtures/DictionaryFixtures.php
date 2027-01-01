<?php

declare(strict_types=1);

namespace App\Catalog\Dictionary\Infrastructure\DataFixtures;

use App\Catalog\Dictionary\Domain\Entity\DictionaryEntry;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class DictionaryFixtures extends Fixture
{
    #[\Override]
    public function load(ObjectManager $manager): void
    {
        $types = ['action' => 'Akcja', 'metroidvania' => 'Metroidvania', 'platformer' => 'Platformówka', 'roguelike' => 'Roguelike', 'rpg' => 'RPG', 'simulation' => 'Symulacja', 'strategy' => 'Strategia'];
        foreach ($types as $value => $label) {
            $manager->persist(new DictionaryEntry(DictionaryEntry::KEY_TYPE, $value, $label));
        }

        $manager->flush();
    }
}
