<?php

declare(strict_types=1);

namespace App\Catalog\Game\Application\Common;

use App\Catalog\Dictionary\Application\Common\TypeLabelResolver;
use App\Catalog\Game\Domain\Entity\Game;
use App\Catalog\Game\Domain\Entity\GameMedia;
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
        /** @var list<array{id: string, type: string, path: string}> */
        public readonly array $media,
    ) {
    }

    public static function fromGame(Game $game, TypeLabelResolver $labels): self
    {
        return new self(
            $game->getId(),
            $game->getTitle(),
            $game->getSlug(),
            $game->getTagline(),
            $game->getDescription(),
            $game->getDeveloper(),
            $game->getTypes(),
            array_map($labels->label(...), $game->getTypes()),
            $game->getTags(),
            $game->getReleaseDate()->format('Y-m-d'),
            $game->getCoverImage(),
            $game->getStoreUrl(),
            $game->isFeatured(),
            $game->getOwner()->getId(),
            $game->getOwner()->getEmail(),
            array_map(static fn (GameMedia $media): array => ['id' => $media->getId()->toRfc4122(), 'type' => $media->getType(), 'path' => $media->getPath()], $game->getMedia()),
        );
    }
}
