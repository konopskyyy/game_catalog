<?php

declare(strict_types=1);

namespace App\Catalog\Game\Infrastructure\DataFixtures;

use App\Catalog\Game\Application\Port\MediaStorageInterface;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameMedia;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class MediaFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(private readonly MediaStorageInterface $storage)
    {
    }

    #[\Override]
    public function getDependencies(): array
    {
        return [AppFixtures::class];
    }

    #[\Override]
    public function load(ObjectManager $manager): void
    {
        $game = $this->getReference('game-hollow-knight', Game::class);

        // Plain colour images stand in for screenshots.
        foreach ([[40, 60, 110], [90, 40, 100]] as [$red, $green, $blue]) {
            $file = (string) tempnam(sys_get_temp_dir(), 'screen');
            $image = imagecreatetruecolor(640, 360) ?: throw new \RuntimeException('Cannot create an image.');
            imagefill($image, 0, 0, (int) imagecolorallocate($image, $red, $green, $blue));
            imagepng($image, $file);
            $game->addMedia($this->storage->store(new \SplFileInfo($file), $game->getId()->toRfc4122()), GameMedia::IMAGE);
            unlink($file);
        }

        $manager->flush();
    }
}
