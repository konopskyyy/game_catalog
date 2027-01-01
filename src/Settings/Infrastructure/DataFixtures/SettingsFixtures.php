<?php

declare(strict_types=1);

namespace App\Settings\Infrastructure\DataFixtures;

use App\Settings\Domain\Entity\Setting;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class SettingsFixtures extends Fixture
{
    #[\Override]
    public function load(ObjectManager $manager): void
    {
        $manager->persist(new Setting(Setting::PATRONITE_URL, 'https://patronite.pl/'));
        $manager->flush();
    }
}
