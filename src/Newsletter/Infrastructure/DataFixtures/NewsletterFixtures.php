<?php

declare(strict_types=1);

namespace App\Newsletter\Infrastructure\DataFixtures;

use App\Newsletter\Domain\Entity\Subscriber;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class NewsletterFixtures extends Fixture
{
    #[\Override]
    public function load(ObjectManager $manager): void
    {
        $confirmed = new Subscriber('subskrybent@poziomjeden.pl');
        $confirmed->confirm(new \DateTimeImmutable('2026-12-01 09:00:00'));
        $manager->persist($confirmed);

        $manager->persist(new Subscriber('oczekujacy@poziomjeden.pl'));
        $manager->flush();
    }
}
