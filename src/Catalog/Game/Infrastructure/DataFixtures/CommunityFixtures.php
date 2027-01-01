<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\DataFixtures;

use App\Auth\Domain\Entity\User;
use App\Auth\Infrastructure\DataFixtures\UserFixtures;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameComment;
use App\Catalog\Game\Domain\Entity\GameRating;
use App\Catalog\Game\Domain\Entity\GameReport;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class CommunityFixtures extends Fixture implements DependentFixtureInterface
{
    #[\Override]
    public function getDependencies(): array
    {
        return [UserFixtures::class, AppFixtures::class];
    }

    #[\Override]
    public function load(ObjectManager $manager): void
    {
        $admin = $this->getReference('admin@poziomjeden.pl', User::class);
        $dev = $this->getReference('dev@poziomjeden.pl', User::class);
        $dev2 = $this->getReference('dev2@poziomjeden.pl', User::class);

        $hollowKnight = $this->getReference('game-hollow-knight', Game::class);
        $celeste = $this->getReference('game-celeste', Game::class);

        $manager->persist(new GameRating($hollowKnight, $dev, 5, new \DateTimeImmutable('2026-12-10 10:00:00')));
        $manager->persist(new GameRating($hollowKnight, $dev2, 4, new \DateTimeImmutable('2026-12-11 10:00:00')));
        $manager->persist(new GameRating($celeste, $admin, 5, new \DateTimeImmutable('2026-12-12 10:00:00')));

        $manager->persist(new GameComment(
            $hollowKnight,
            $dev,
            'Świetna atmosfera i precyzyjna walka. Polecam każdemu fanowi metroidvanii.',
            new \DateTimeImmutable('2026-12-20 12:00:00'),
        ));
        $manager->persist(new GameComment(
            $hollowKnight,
            $dev2,
            'Ścieżka dźwiękowa robi ogromne wrażenie, zwłaszcza podczas walk z bossami.',
            new \DateTimeImmutable('2026-12-21 15:30:00'),
        ));

        $manager->persist(new GameReport(
            $celeste,
            null,
            'blad',
            'W opisie przydałaby się informacja o trybie pomocniczym na stronie gry.',
            'gosc@example.com',
            new \DateTimeImmutable('2026-12-22 08:15:00'),
        ));

        $resolved = new GameReport(
            $hollowKnight,
            $dev,
            'niedzialajacy-link',
            'Sprawdzono odnośnik do sklepu i działa poprawnie.',
            'dev@poziomjeden.pl',
            new \DateTimeImmutable('2026-12-15 09:00:00'),
        );
        $resolved->resolve(new \DateTimeImmutable('2026-12-16 09:00:00'));
        $manager->persist($resolved);

        $manager->flush();
    }
}
