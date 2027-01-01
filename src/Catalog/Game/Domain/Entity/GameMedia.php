<?php

declare(strict_types=1);

namespace App\Catalog\Game\Domain\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * A screenshot or a video of a game. The file itself is in the object storage.
 */
#[ORM\Entity]
#[ORM\Table(name: 'game_media')]
class GameMedia
{
    public const IMAGE = 'image';
    public const VIDEO = 'video';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'media')]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Game $game,
        #[ORM\Column(length: 255)]
        private string $path,
        #[ORM\Column(length: 10)]
        private string $type,
    ) {
        $this->id = Uuid::v7();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getGame(): Game
    {
        return $this->game;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getType(): string
    {
        return $this->type;
    }
}
