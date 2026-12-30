<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Common;

use App\Catalog\Dictionary\Application\TypeLabels\TypeLabels;
use App\Catalog\Game\Domain\Entity\Game;
use Symfony\Component\Uid\Uuid;

final class GameDto
{
    /**
     * @param list<string> $types
     * @param list<string> $typeLabels
     * @param list<string> $tags
     */
    public function __construct(
        public readonly Uuid $id,
        public readonly string $title,
        public readonly string $slug,
        public readonly string $tagline,
        public readonly string $description,
        public readonly string $developer,
        public readonly array $types,
        public readonly array $typeLabels,
        public readonly array $tags,
        public readonly string $releaseDate,
        public readonly string $coverImage,
        public readonly ?string $storeUrl,
        public readonly bool $featured,
        public readonly Uuid $ownerId,
        public readonly string $ownerEmail,
    ) {
    }

    public static function fromGame(Game $game): self
    {
        return new self(
            $game->getId(),
            $game->getTitle(),
            $game->getSlug(),
            $game->getTagline(),
            $game->getDescription(),
            $game->getDeveloper(),
            $game->getTypes(),
            array_map(TypeLabels::label(...), $game->getTypes()),
            $game->getTags(),
            $game->getReleaseDate()->format('Y-m-d'),
            $game->getCoverImage(),
            $game->getStoreUrl(),
            $game->isFeatured(),
            $game->getOwner()->getId(),
            $game->getOwner()->getEmail(),
        );
    }
}
