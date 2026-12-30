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
        foreach (['action', 'metroidvania', 'platformer', 'roguelike', 'rpg', 'simulation', 'strategy'] as $value) {
            $manager->persist(new DictionaryEntry(DictionaryEntry::KEY_TYPE, $value));
        }

        $manager->flush();
    }
}
